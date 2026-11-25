<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Exceptions\BusinessException;
use App\Exceptions\Nota\CancelamentoRecusadoException;
use App\Exceptions\Nota\DadosNotaInvalidosException;
use App\Exceptions\Nota\NotaNaoEncontradaException;
use App\Exceptions\Nota\OperacaoNotaEmAndamentoException;
use App\Exceptions\Nota\SefinSemRespostaException;
use App\Exceptions\Nota\TransicaoInvalidaException;
use App\Exceptions\NotFoundException;
use App\Integrations\Nfse\ErroSefin;
use App\Integrations\Nfse\ResultadoEvento;
use App\Jobs\Nota\GerarDanfseJob;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Midia\MidiaService;
use App\Services\Nfse\EmissaoDpsService;
use App\Services\Nfse\LeitorXmlNfse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final readonly class CancelamentoNotaService
{
    public function __construct(
        private NotaFiscalRepositoryInterface $notas,
        private TransicaoNota $transicao,
        private EmissaoDpsService $emissao,
        private LeitorXmlNfse $leitor,
    ) {}

    public function cancelar(User $autor, Empresa $empresa, int $notaId, string $codigoMotivo, string $motivo): NotaFiscal
    {
        $nota = $this->notas->buscarDaEmpresa($empresa, $notaId);
        $pedido = (string) Str::uuid();

        $nota = DB::transaction(function () use ($nota, $autor, $empresa, $pedido, $codigoMotivo, $motivo): NotaFiscal {
            $travada = $this->notas->travar($nota->id) ?? throw new NotaNaoEncontradaException;
            if ($travada->status !== StatusNotaEnum::AUTORIZADA) {
                throw new TransicaoInvalidaException($travada->status, StatusNotaEnum::CANCELADA);
            }
            if ($travada->cancelamento_pendente !== null || $this->notas->temSubstitutaEmAndamento($travada)) {
                throw new OperacaoNotaEmAndamentoException;
            }
            if ($travada->dados_fiscais['cnpj_prestador'] !== $empresa->cnpj) {
                throw new DadosNotaInvalidosException('O CNPJ atual precisa ser o mesmo prestador da nota.');
            }

            return $this->notas->atualizar($travada, [
                'cancelamento_pendente' => ['pedido' => $pedido, 'autor' => $autor->id, 'codigo' => $codigoMotivo, 'motivo' => $motivo],
                'reconciliar_cancelamento_em' => now()->addSeconds(max(120, 2 * (int) config('nfse.tempo_limite_segundos', 30) + 30)),
            ]);
        });

        try {
            $resultado = $this->emissao->cancelar($empresa, (string) $nota->chave_acesso, $nota->ambiente, $codigoMotivo, $motivo);
        } catch (BusinessException|NotFoundException $e) {
            // São validações locais ocorridas antes do POST.
            $this->encerrarRecusa($nota, []);

            throw $e;
        }

        if ($resultado->registrado() && $resultado->xmlEvento !== null) {
            return $this->registrar($nota, $resultado->xmlEvento) ?? throw new SefinSemRespostaException;
        }
        if ($resultado->situacao === ResultadoEvento::REJEITADO) {
            $this->encerrarRecusa($nota, $resultado->erros);

            throw new CancelamentoRecusadoException(implode(' ', array_map(fn (ErroSefin $e) => rtrim($e->descricao, '.').'.', $resultado->erros)));
        }

        throw new SefinSemRespostaException;
    }

    public function reconciliar(int $notaId): void
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->find($notaId);
        if ($nota === null || $nota->reconciliar_cancelamento_em === null || $nota->reconciliar_cancelamento_em->isFuture()) {
            return;
        }

        $empresa = Empresa::query()->withoutGlobalScopes()->findOrFail($nota->empresa_id);
        try {
            $resultado = $this->emissao->consultarCancelamento($empresa, (string) $nota->chave_acesso, $nota->ambiente);
        } catch (BusinessException|NotFoundException) {
            $resultado = new ResultadoEvento(ResultadoEvento::INCERTO);
        }

        $xml = $resultado->xmlEvento;
        if ($xml !== null && $this->registrar($nota, $xml) !== null) {
            return;
        }

        if ($resultado->situacao === ResultadoEvento::NAO_ENCONTRADO && $nota->status === StatusNotaEnum::AUTORIZADA) {
            $this->encerrarRecusa($nota, []);

            return;
        }

        DB::transaction(function () use ($nota): void {
            $travada = $this->notas->travar($nota->id);
            if ($travada?->reconciliar_cancelamento_em !== null) {
                $this->notas->atualizar($travada, ['reconciliar_cancelamento_em' => now()->addMinutes(15)]);
            }
        });
    }

    private function registrar(NotaFiscal $nota, string $xml): ?NotaFiscal
    {
        $evento = $this->leitor->eventoCancelamento($xml, (string) $nota->chave_acesso);
        if ($evento === null) {
            return null;
        }

        return DB::transaction(function () use ($nota, $xml, $evento): ?NotaFiscal {
            $travada = $this->notas->travar($nota->id);
            if ($travada === null || $travada->cancelamento_pendente !== $nota->cancelamento_pendente
                || $travada->reconciliar_cancelamento_em === null) {
                return $travada?->status === StatusNotaEnum::CANCELADA ? $travada : null;
            }

            $caminho = "contas/{$nota->conta_id}/empresas/{$nota->empresa_id}/notas/{$nota->id}/evento-cancelamento.xml";
            $gravado = Storage::disk(MidiaService::disco())->put($caminho, $xml);
            $campos = [
                'cancelamento_pendente' => null,
                'evento_cancelamento_caminho' => $gravado ? $caminho : null,
                'reconciliar_cancelamento_em' => $gravado ? null : now()->addMinutes(15),
            ];
            if ($travada->status === StatusNotaEnum::CANCELADA) {
                return $this->notas->atualizar($travada, $campos);
            }

            $pendente = $travada->cancelamento_pendente;
            $autor = $pendente['autor'];
            $motivo = $evento['motivo'];
            // A consulta pode devolver o texto recodificado. Só recupera o original se ele corresponder ao pedido.
            if (($pendente['codigo'] ?? null) === $evento['codigo']
                && ($pendente['motivo'] ?? null) === mb_convert_encoding($motivo, 'Windows-1252', 'UTF-8')) {
                $motivo = $pendente['motivo'];
            }
            $cancelada = $this->transicao->aplicar($travada, StatusNotaEnum::CANCELADA, TipoEventoNotaEnum::CANCELADA, $campos + [
                'cancelada_em' => $evento['processadoEm'],
                'cancelada_por' => $autor,
                'motivo_cancelamento_codigo' => $evento['codigo'],
                'motivo_cancelamento' => $motivo,
                'pdf_caminho' => null,
            ], ['motivo' => $evento['codigo']], $autor);

            GerarDanfseJob::dispatch($cancelada->id, enviarEmail: false)->afterCommit();

            return $cancelada;
        });
    }

    /** @param list<ErroSefin> $erros */
    private function encerrarRecusa(NotaFiscal $nota, array $erros): void
    {
        DB::transaction(function () use ($nota, $erros): void {
            $travada = $this->notas->travar($nota->id);
            if ($travada === null || $travada->cancelamento_pendente !== $nota->cancelamento_pendente) {
                return;
            }

            $this->notas->atualizar($travada, ['cancelamento_pendente' => null, 'reconciliar_cancelamento_em' => null]);
            if ($erros !== []) {
                $this->notas->registrarEvento($travada, TipoEventoNotaEnum::CANCELAMENTO_RECUSADO, $travada->status, $travada->status, [
                    'codigos' => array_map(fn (ErroSefin $e) => $e->codigo, $erros),
                ], $nota->cancelamento_pendente['autor']);
            }
        });
    }
}
