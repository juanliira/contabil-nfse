<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Enums\Conta\StatusContaEnum;
use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Enums\Permissao\PermissoesEnum;
use App\Exceptions\BusinessException;
use App\Exceptions\NotFoundException;
use App\Integrations\Nfse\ErroSefin;
use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\SituacaoConsultaDpsEnum;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Jobs\Nota\EmitirNotaJob;
use App\Jobs\Nota\GerarDanfseJob;
use App\Models\Conta;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Midia\MidiaService;
use App\Services\Nfse\ContextoEmissao;
use App\Services\Nfse\Dps\MontadorDps;
use App\Services\Nfse\DpsAssinada;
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
    private const string AUTORIZACAO_REVOGADA = 'A autorização para emitir deixou de ser válida. Confira o acesso do responsável e a configuração da empresa.';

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
            $this->comTrava($nota->id, StatusNotaEnum::PROCESSANDO, fn (NotaFiscal $n) => $n->enviada_em === null ? null : $this->marcarIncerta($n, 'envio_interrompido'));

            return;
        }

        $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id);

        if (!$this->podeEnviar($nota, $empresa)) {
            $this->comTrava($nota->id, StatusNotaEnum::PROCESSANDO, function (NotaFiscal $travada): void {
                if ($travada->enviada_em === null) {
                    $this->rejeitar($travada, [new ErroSefin('AUTORIZACAO_EMISSAO_REVOGADA', self::AUTORIZACAO_REVOGADA)]);
                }
            });

            return;
        }

        try {
            if ($this->municipioForaDoEmissorNacional($empresa, $nota)) {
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

        if (!$this->registrarTentativa($nota, $dps)) {
            return;
        }

        $resultado = $this->emissao->enviar($dps);
        if ($resultado->situacao === SituacaoEmissaoEnum::REJEITADA) {
            $corrigida = $this->comTrava($nota->id, StatusNotaEnum::PROCESSANDO, fn (NotaFiscal $n) => $this->corrigirInscricaoMunicipal($n, $resultado));
            if ($corrigida !== null) {
                try {
                    $dps = $this->emissao->assinar($empresa, $this->montagem->dados($corrigida));
                } catch (BusinessException|NotFoundException $e) {
                    $codigo = method_exists($e, 'getInternalErrorCode') ? $e->getInternalErrorCode() : 'ERRO_ANTES_DO_ENVIO';
                    $this->rejeitarSemEnviar($nota, $codigo, $e->getMessage());

                    return;
                }

                if (!$this->registrarTentativa($corrigida, $dps)) {
                    return;
                }

                $resultado = $this->emissao->enviar($dps);
            }
        }

        $this->aplicarResultado($nota->id, $resultado);
    }

    private function podeEnviar(NotaFiscal $nota, Empresa $empresa): bool
    {
        if (!$empresa->ativa || $empresa->ambiente_emissao !== $nota->ambiente
            || $empresa->cnpj !== $nota->dados_fiscais['cnpj_prestador']
            || Conta::query()->find($nota->conta_id)?->status !== StatusContaEnum::ATIVA) {
            return false;
        }

        $autor = User::query()->withoutGlobalScope('conta')->where('conta_id', $nota->conta_id)->find($nota->emitida_por);
        if ($autor === null || !$autor->estaAtivo() || !$autor->hasVerifiedEmail()
            || $autor->precisaConfigurarDuasEtapas()) {
            return false;
        }

        $anterior = getPermissionsTeamId();
        setPermissionsTeamId($nota->conta_id);
        try {
            $permissao = $nota->substitui_nota_id === null ? PermissoesEnum::NOTAS_EMITIR : PermissoesEnum::NOTAS_CANCELAR;

            return $autor->hasPermissionTo($permissao->value)
                && ($autor->ehDoEscritorio() || $empresa->usuarios()->whereKey($autor->id)->exists());
        } finally {
            setPermissionsTeamId($anterior);
        }
    }

    private function registrarTentativa(NotaFiscal $nota, DpsAssinada $dps): bool
    {
        return $this->comTrava($nota->id, StatusNotaEnum::PROCESSANDO, function (NotaFiscal $n) use ($nota, $dps): bool {
            if ($n->enviada_em?->getTimestamp() !== $nota->enviada_em?->getTimestamp()
                || $n->dps_hash !== $nota->dps_hash || $n->correcao_im_dps !== $nota->correcao_im_dps) {
                return false;
            }

            $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($n->empresa_id);
            if (!$this->podeEnviar($n, $empresa)) {
                $this->rejeitar($n, [new ErroSefin('AUTORIZACAO_EMISSAO_REVOGADA', self::AUTORIZACAO_REVOGADA)]);

                return false;
            }

            $hash = $this->leitorXml->hashDps($dps->xml);
            $n = $this->notas->atualizar($n, [
                'enviada_em' => now(),
                'primeiro_envio_em' => $n->primeiro_envio_em ?? now(),
                'dps_hash' => $hash,
                'dps_hash_anterior' => $hash !== $n->dps_hash ? $n->dps_hash : $n->dps_hash_anterior,
                'updated_at' => now(),
            ]);
            $detalhe = $n->correcao_im_dps === null ? [] : ['codigo' => $n->correcao_im_dps];
            $this->notas->registrarEvento($n, TipoEventoNotaEnum::ENVIADA, $n->status, $n->status, $detalhe);

            return true;
        }) === true;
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
            $consulta = $this->emissao->consultarPorId($empresa, $nota->id_dps, $nota->ambiente, ...$this->hashesDaNota($nota));
        } catch (BusinessException|NotFoundException) {
            // Sem certificado não há como consultar: continua incerta, tenta de novo depois.
            $consulta = null;
        }

        $this->comTrava($nota->id, StatusNotaEnum::INCERTA, function (NotaFiscal $n) use ($consulta, $empresa): void {
            $situacao = $consulta?->situacao ?? SituacaoConsultaDpsEnum::SEM_RESPOSTA;
            $this->notas->registrarEvento($n, TipoEventoNotaEnum::CONSULTADA, $n->status, $n->status, ['resultado' => $situacao->value]);

            match ($situacao) {
                SituacaoConsultaDpsEnum::GEROU_NFSE => $this->autorizar($n, $consulta->resultado),
                SituacaoConsultaDpsEnum::NAO_ENCONTRADA => !$n->bloquear_reenvio
                    && $this->podeEnviar($n, $empresa->refresh())
                    && $this->proximaConsulta(0, $n->primeiro_envio_em ?? $n->enviada_em) !== null
                    ? $this->reenviar($n)
                    : $this->agendarNovaConsulta($n),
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
                SituacaoEmissaoEnum::REJEITADA => $this->rejeitar($n, $resultado->erros),
                SituacaoEmissaoEnum::DUPLICADA, SituacaoEmissaoEnum::INCERTA => $this->aplicarIncerteza($n, $resultado),
            };
        });
    }

    private function corrigirInscricaoMunicipal(NotaFiscal $nota, ResultadoEmissao $resultado): ?NotaFiscal
    {
        $fiscal = $nota->dados_fiscais;
        if ($nota->correcao_im_dps !== null || isset($fiscal['correcao_im_dps'])) {
            return null;
        }

        $codigos = $resultado->codigosDeErro();
        $omitir = in_array('E0120', $codigos, true);
        $incluir = in_array('E0116', $codigos, true);
        if ($omitir === $incluir) {
            return null;
        }

        $enviada = $fiscal['inscricao_municipal'] ?? null;
        $corrigida = $omitir ? null : ($fiscal['inscricao_municipal_cadastrada'] ?? null);
        if ($enviada === $corrigida || ($incluir && ($enviada !== null || blank($corrigida)))) {
            return null;
        }

        $this->contexto($nota)->guardar(['informar_im' => $incluir]);

        return $this->notas->atualizar($nota, ['correcao_im_dps' => $omitir ? 'E0120' : 'E0116']);
    }

    private function hashesDaNota(NotaFiscal $nota): array
    {
        if ($nota->dps_hash !== null) {
            return [$nota->dps_hash, $nota->dps_hash_anterior];
        }

        // Notas já existentes podem ser conferidas pela cópia fiscal que foi enviada.
        return [$this->leitorXml->hashDps(MontadorDps::paraAmbiente($nota->ambiente)->montar($this->montagem->dados($nota))['xml'])];
    }

    private function aplicarIncerteza(NotaFiscal $nota, ResultadoEmissao $resultado): void
    {
        if (in_array('E0014', $resultado->codigosDeErro(), true)) {
            $nota = $this->notas->atualizar($nota, ['bloquear_reenvio' => true]);
        }
        if ($nota->status !== StatusNotaEnum::INCERTA) {
            $this->marcarIncerta($nota, 'sem_resposta');
        }
    }

    private function autorizar(NotaFiscal $nota, ResultadoEmissao $resultado): void
    {
        $campos = [
            'chave_acesso' => $resultado->chaveAcesso,
            'autorizada_em' => now(),
            'proxima_consulta_em' => null,
            'rejeicao_codigo' => null,
            'rejeicao_mensagem' => null,
            'recuperar_xml_em' => now()->addMinute(),
        ];

        if ($resultado->xmlNfse !== null) {
            $campos = array_replace($campos, $this->guardarXml($nota, (string) $resultado->chaveAcesso, $resultado->xmlNfse));
        }

        $this->transicao->aplicar($nota, StatusNotaEnum::AUTORIZADA, TipoEventoNotaEnum::AUTORIZADA, $campos);
        // PDF e e-mail depois do commit, fora do caminho da autorização.
        if (isset($campos['xml_caminho'])) {
            GerarDanfseJob::dispatch($nota->id)->afterCommit();
        }

        if ($nota->substitui_nota_id !== null) {
            $this->marcarSubstituida($nota->substitui_nota_id, $nota->id);
        }
    }

    public function recuperarXml(int $notaId): void
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->find($notaId);
        if ($nota === null || $nota->xml_caminho !== null || $nota->chave_acesso === null || $nota->recuperar_xml_em === null || $nota->recuperar_xml_em->isFuture()) {
            return;
        }
        $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id);
        try {
            $xml = $this->emissao->buscarXml($empresa, $nota->chave_acesso, $nota->ambiente);
        } catch (BusinessException|NotFoundException) {
            $xml = null;
        }

        $this->comTrava($notaId, [StatusNotaEnum::AUTORIZADA, StatusNotaEnum::CANCELADA, StatusNotaEnum::SUBSTITUIDA], function (NotaFiscal $n) use ($xml): void {
            if ($n->xml_caminho !== null) {
                return;
            }
            $campos = $this->leitorXml->pertenceADps($xml, $n->chave_acesso, ...$this->hashesDaNota($n))
                ? $this->guardarXml($n, $n->chave_acesso, $xml)
                : [];
            $this->notas->atualizar($n, $campos + ['recuperar_xml_em' => now()->addMinutes(15)]);
            if (isset($campos['xml_caminho'])) {
                GerarDanfseJob::dispatch($n->id, enviarEmail: $n->status === StatusNotaEnum::AUTORIZADA)->afterCommit();
            }
        });
    }

    private function guardarXml(NotaFiscal $nota, string $chave, string $xml): array
    {
        $caminho = "contas/{$nota->conta_id}/empresas/{$nota->empresa_id}/notas/{$nota->id}/nfse-{$chave}.xml";
        if (!Storage::disk(MidiaService::disco())->put($caminho, $xml)) {
            Log::warning('[EnvioNota] Falha ao guardar XML', ['nota_id' => $nota->id]);

            return [];
        }
        $lido = $this->leitorXml->ler($xml);

        return ['xml_caminho' => $caminho, 'numero_nfse' => $lido['numero'], 'valor_liquido' => $lido['valorLiquido'], 'recuperar_xml_em' => null];
    }

    public function recuperarEventoSubstituicao(int $notaId): void
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->find($notaId);
        if ($nota === null || $nota->status !== StatusNotaEnum::SUBSTITUIDA || $nota->chave_acesso === null
            || $nota->recuperar_evento_substituicao_em === null || $nota->recuperar_evento_substituicao_em->isFuture()) {
            return;
        }

        $chaveSubstituta = NotaFiscal::query()->withoutGlobalScopes()
            ->where('conta_id', $nota->conta_id)
            ->where('empresa_id', $nota->empresa_id)
            ->where('ambiente', $nota->ambiente->value)
            ->where('substitui_nota_id', $nota->id)
            ->whereNotNull('chave_acesso')
            ->value('chave_acesso');

        $xml = null;
        if ($chaveSubstituta !== null) {
            $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id);
            try {
                $resultado = $this->emissao->consultarSubstituicao($empresa, $nota->chave_acesso, $nota->ambiente);
                $xml = $resultado->registrado() ? $resultado->xmlEvento : null;
            } catch (BusinessException|NotFoundException) {
                // O agendador tenta novamente se a credencial voltar a ficar disponível.
            }
        }
        $eventoValido = $xml !== null && $this->leitorXml->chaveSubstitutaDoEvento($xml, $nota->chave_acesso) === $chaveSubstituta;

        $this->comTrava($notaId, StatusNotaEnum::SUBSTITUIDA, function (NotaFiscal $atual) use ($eventoValido, $xml, $chaveSubstituta): void {
            if ($atual->recuperar_evento_substituicao_em === null || $atual->recuperar_evento_substituicao_em->isFuture()) {
                return;
            }

            $campos = ['recuperar_evento_substituicao_em' => $chaveSubstituta === null ? null : now()->addMinutes(15)];
            if ($eventoValido) {
                $caminho = "contas/{$atual->conta_id}/empresas/{$atual->empresa_id}/notas/{$atual->id}/evento-substituicao.xml";
                if (Storage::disk(MidiaService::disco())->put($caminho, $xml)) {
                    $campos = ['evento_substituicao_caminho' => $caminho, 'recuperar_evento_substituicao_em' => null];
                }
            }

            $this->notas->atualizar($atual, $campos);
        });
    }

    /** RN7: autorizada a nova, a Sefin cancelou a anterior por substituição; aqui ela vira `substituida`. */
    private function marcarSubstituida(int $originalId, int $novaId): void
    {
        $original = $this->notas->travar($originalId);
        if ($original === null || $original->status !== StatusNotaEnum::AUTORIZADA) {
            return;
        }

        $this->transicao->aplicar($original, StatusNotaEnum::SUBSTITUIDA, TipoEventoNotaEnum::SUBSTITUIDA, [
            'pdf_caminho' => null,
            'recuperar_evento_substituicao_em' => now(),
        ], ['substituta' => $novaId]);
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
            'proxima_consulta_em' => $this->proximaConsulta(0, $nota->primeiro_envio_em ?? $nota->enviada_em),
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
        $proxima = $this->proximaConsulta($tentativas, $nota->primeiro_envio_em ?? $nota->enviada_em);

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

    private function municipioForaDoEmissorNacional(Empresa $empresa, NotaFiscal $nota): bool
    {
        $contexto = $this->contexto($nota);
        $convenio = $contexto->convenioVigente();
        if ($convenio !== null) {
            return !$convenio;
        }

        $adere = $this->emissao->municipioEmiteNoNacional($empresa, (string) $nota->dados_fiscais['municipio_emissor'], $nota->ambiente);
        if ($adere !== null) {
            $contexto->guardar(['convenio' => $adere, 'convenio_consultado_em' => now()]);
        }

        return $adere === false;
    }

    private function contexto(NotaFiscal $nota): ContextoEmissao
    {
        return new ContextoEmissao($nota->empresa_id, $nota->dados_fiscais['cnpj_prestador'], (string) $nota->dados_fiscais['municipio_emissor'], $nota->ambiente);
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
