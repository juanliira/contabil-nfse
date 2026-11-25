<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Integrations\Nfse\ErroSefin;
use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\SituacaoConsultaDpsEnum;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Jobs\Nota\EmitirNotaJob;
use App\Jobs\Nota\GerarDanfseJob;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Midia\MidiaService;
use App\Services\Nfse\EmissaoDpsService;
use App\Services\Nfse\LeitorXmlNfse;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * O lado do worker (ESPECIFICACAO §7.4): envia a nota e decide as incertas.
 * Nada aqui reenvia às cegas: `enviada_em` é gravado antes de falar com a
 * Sefin, e uma nota que volta com ele preenchido vira incerta (RN4).
 */
final readonly class EnvioNotaService
{
    public const string CODIGO_MUNICIPIO_FORA = 'MUNICIPIO_FORA_EMISSOR_NACIONAL';

    public function __construct(
        private NotaFiscalRepositoryInterface $notas,
        private TransicaoNota $transicao,
        private EmissaoDpsService $emissao,
        private MontagemDpsDaNota $montagem,
        private LeitorXmlNfse $leitorXml,
    ) {}

    public function enviar(int $notaId): void
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->find($notaId);
        if ($nota === null || $nota->status !== StatusNotaEnum::PROCESSANDO) {
            return;
        }

        if ($nota->enviada_em !== null) {
            // Envio anterior interrompido (worker caiu no meio): não sabemos se chegou.
            $this->comTrava($nota->id, StatusNotaEnum::PROCESSANDO, fn (NotaFiscal $n) => $this->marcarIncerta($n, 'envio_interrompido'));

            return;
        }

        $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id);

        try {
            if ($this->municipioForaDoEmissorNacional($empresa)) {
                $this->rejeitarSemEnviar($nota, self::CODIGO_MUNICIPIO_FORA, "O município {$empresa->municipio_nome} ainda não emite pelo Emissor Nacional (padrão nacional da NFS-e).");

                return;
            }
            $dps = $this->emissao->assinar($empresa, $this->montagem->dados($nota));
        } catch (BusinessException|NotFoundException $e) {
            // DPS fora do XSD, certificado vencido ou ausente: nada saiu, o número fica sem uso.
            $codigo = method_exists($e, 'getInternalErrorCode') ? $e->getInternalErrorCode() : 'ERRO_ANTES_DO_ENVIO';
            $this->rejeitarSemEnviar($nota, $codigo, $e->getMessage());

            return;
        }

        $marcada = $this->comTrava($nota->id, StatusNotaEnum::PROCESSANDO, function (NotaFiscal $n): ?NotaFiscal {
            if ($n->enviada_em !== null) {
                return null; // Outro worker já enviou.
            }
            // updated_at também anda: a rede de segurança só pega nota parada de verdade.
            $n = $this->notas->atualizar($n, ['enviada_em' => now(), 'updated_at' => now()]);
            $this->notas->registrarEvento($n, TipoEventoNotaEnum::ENVIADA, $n->status, $n->status);

            return $n;
        });

        if ($marcada === null) {
            return;
        }

        $this->aplicarResultado($nota->id, $this->emissao->enviar($dps));
    }

    /** RN4: decide uma nota incerta consultando a Sefin pelo Id da DPS. */
    public function consultarIncerta(int $notaId): void
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->find($notaId);
        if ($nota === null || $nota->status !== StatusNotaEnum::INCERTA) {
            return;
        }

        $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id);

        try {
            $consulta = $this->emissao->consultarPorId($empresa, $nota->id_dps, $nota->ambiente);
        } catch (BusinessException|NotFoundException) {
            // Sem certificado não há como consultar: continua incerta, tenta de novo depois.
            $consulta = null;
        }

        $this->comTrava($nota->id, StatusNotaEnum::INCERTA, function (NotaFiscal $n) use ($consulta): void {
            $situacao = $consulta?->situacao ?? SituacaoConsultaDpsEnum::SEM_RESPOSTA;
            $this->notas->registrarEvento($n, TipoEventoNotaEnum::CONSULTADA, $n->status, $n->status, ['resultado' => $situacao->value]);

            match ($situacao) {
                SituacaoConsultaDpsEnum::GEROU_NFSE => $this->autorizar($n, $consulta->resultado),
                SituacaoConsultaDpsEnum::NAO_ENCONTRADA => $this->reenviar($n),
                SituacaoConsultaDpsEnum::SEM_RESPOSTA => $this->agendarNovaConsulta($n),
            };
        });
    }

    private function aplicarResultado(int $notaId, ResultadoEmissao $resultado): void
    {
        // Pode estar incerta se outro worker achou o envio interrompido: as duas levam ao mesmo fim.
        $this->comTrava($notaId, [StatusNotaEnum::PROCESSANDO, StatusNotaEnum::INCERTA], function (NotaFiscal $n) use ($resultado): void {
            match ($resultado->situacao) {
                SituacaoEmissaoEnum::AUTORIZADA => $this->autorizar($n, $resultado),
                SituacaoEmissaoEnum::REJEITADA, SituacaoEmissaoEnum::DUPLICADA => $this->rejeitar($n, $resultado->erros),
                SituacaoEmissaoEnum::INCERTA => $n->status === StatusNotaEnum::INCERTA ? null : $this->marcarIncerta($n, 'sem_resposta'),
            };
        });
    }

    private function autorizar(NotaFiscal $nota, ResultadoEmissao $resultado): void
    {
        $campos = [
            'chave_acesso' => $resultado->chaveAcesso,
            'autorizada_em' => now(),
            'proxima_consulta_em' => null,
            'rejeicao_codigo' => null,
            'rejeicao_mensagem' => null,
        ];

        if ($resultado->xmlNfse !== null) {
            $lido = $this->leitorXml->ler($resultado->xmlNfse);
            $caminho = "contas/{$nota->conta_id}/empresas/{$nota->empresa_id}/notas/{$nota->id}/nfse-{$resultado->chaveAcesso}.xml";
            Storage::disk(MidiaService::disco())->put($caminho, $resultado->xmlNfse);
            $campos += ['xml_caminho' => $caminho, 'numero_nfse' => $lido['numero'], 'valor_liquido' => $lido['valorLiquido']];
        }

        $this->transicao->aplicar($nota, StatusNotaEnum::AUTORIZADA, TipoEventoNotaEnum::AUTORIZADA, $campos);
        // PDF e e-mail depois do commit, fora do caminho da autorização.
        GerarDanfseJob::dispatch($nota->id)->afterCommit();

        if ($nota->substitui_nota_id !== null) {
            $this->marcarSubstituida($nota->substitui_nota_id, $nota->id);
        }
    }

    /** RN7: autorizada a nova, a Sefin cancelou a anterior por substituição; aqui ela vira `substituida`. */
    private function marcarSubstituida(int $originalId, int $novaId): void
    {
        $original = $this->notas->travar($originalId);
        if ($original === null || $original->status !== StatusNotaEnum::AUTORIZADA) {
            return;
        }

        $this->transicao->aplicar($original, StatusNotaEnum::SUBSTITUIDA, TipoEventoNotaEnum::SUBSTITUIDA, [], ['substituta' => $novaId]);
        GerarDanfseJob::dispatch($original->id, enviarEmail: false)->afterCommit();
    }

    /** @param  list<ErroSefin>  $erros */
    private function rejeitar(NotaFiscal $nota, array $erros): void
    {
        $primeiro = $erros[0] ?? new ErroSefin('SEM_CODIGO', 'A Sefin recusou a nota sem informar o motivo.');

        $this->transicao->aplicar($nota, StatusNotaEnum::REJEITADA, TipoEventoNotaEnum::REJEITADA, [
            'rejeicao_codigo' => $primeiro->codigo,
            'rejeicao_mensagem' => implode("\n", array_map(fn (ErroSefin $e) => $e->descricao, $erros)),
            'erros' => array_map(fn (ErroSefin $e) => ['codigo' => $e->codigo, 'descricao' => $e->descricao, 'complemento' => $e->complemento], $erros),
            'proxima_consulta_em' => null,
        ], ['codigos' => array_map(fn (ErroSefin $e) => $e->codigo, $erros)]);
    }

    private function rejeitarSemEnviar(NotaFiscal $nota, string $codigo, string $mensagem): void
    {
        $this->comTrava($nota->id, StatusNotaEnum::PROCESSANDO, fn (NotaFiscal $n) => $this->rejeitar($n, [new ErroSefin($codigo, $mensagem)]));
    }

    private function marcarIncerta(NotaFiscal $nota, string $motivo): void
    {
        $this->transicao->aplicar($nota, StatusNotaEnum::INCERTA, TipoEventoNotaEnum::INCERTA, [
            'proxima_consulta_em' => $this->proximaConsulta(0, $nota->enviada_em),
            'tentativas_consulta' => 0,
        ], ['motivo' => $motivo]);
    }

    private function reenviar(NotaFiscal $nota): void
    {
        $this->transicao->aplicar($nota, StatusNotaEnum::PROCESSANDO, TipoEventoNotaEnum::REENVIO, [
            'enviada_em' => null,
            'proxima_consulta_em' => null,
        ]);
        EmitirNotaJob::dispatch($nota->id)->afterCommit();
    }

    private function agendarNovaConsulta(NotaFiscal $nota): void
    {
        $tentativas = $nota->tentativas_consulta + 1;
        $proxima = $this->proximaConsulta($tentativas, $nota->enviada_em);

        if ($proxima === null) {
            // Esgotou: continua incerta e vira pendência do escritório (nunca reenvia sem saber).
            Log::warning('[EnvioNota] nota incerta sem resposta da Sefin depois do prazo', ['nota_id' => $nota->id]);
        }

        $this->notas->atualizar($nota, ['tentativas_consulta' => $tentativas, 'proxima_consulta_em' => $proxima]);
    }

    /** Espera crescente (config nfse.consulta_incerta_*); null quando passou do prazo total. */
    private function proximaConsulta(int $tentativas, mixed $enviadaEm): ?CarbonImmutable
    {
        $agora = CarbonImmutable::now();
        $esperas = (array) config('nfse.consulta_incerta_minutos', [1, 2, 5, 15, 30, 60]);
        $limite = CarbonImmutable::parse($enviadaEm ?? $agora)->addHours((int) config('nfse.consulta_incerta_horas', 24));
        $proxima = $agora->addMinutes((int) ($esperas[$tentativas] ?? end($esperas)));

        return $proxima->lessThanOrEqualTo($limite) ? $proxima : null;
    }

    private function municipioForaDoEmissorNacional(Empresa $empresa): bool
    {
        $validade = (int) config('nfse.convenio_validade_dias', 7);
        $recente = $empresa->emissor_nacional_consultado_em?->greaterThan(now()->subDays($validade)) ?? false;

        if (!$recente) {
            $adere = $this->emissao->municipioEmiteNoNacional($empresa);
            if ($adere !== null) {
                Empresa::query()->withoutGlobalScopes()->whereKey($empresa->id)
                    ->update(['emissor_nacional' => $adere, 'emissor_nacional_consultado_em' => now()]);
                $empresa->emissor_nacional = $adere;
            }
        }

        // Sem resposta do ADN: segue e deixa a Sefin decidir (E0039 vira rejeição com o motivo).
        return $empresa->emissor_nacional === false;
    }

    /**
     * Roda `$passo` com a nota travada, só se o status ainda for o esperado.
     *
     * @param  StatusNotaEnum|list<StatusNotaEnum>  $esperado
     */
    private function comTrava(int $notaId, StatusNotaEnum|array $esperado, callable $passo): mixed
    {
        $esperados = is_array($esperado) ? $esperado : [$esperado];

        return DB::transaction(function () use ($notaId, $esperados, $passo) {
            $nota = $this->notas->travar($notaId);

            return $nota !== null && in_array($nota->status, $esperados, true) ? $passo($nota) : null;
        });
    }
}
