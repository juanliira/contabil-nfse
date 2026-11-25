<?php

declare(strict_types=1);

namespace App\Services\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Exceptions\Nota\CancelamentoRecusadoException;
use App\Exceptions\Nota\OperacaoNotaEmAndamentoException;
use App\Exceptions\Nota\SefinSemRespostaException;
use App\Exceptions\Nota\TransicaoInvalidaException;
use App\Integrations\Nfse\ErroSefin;
use App\Integrations\Nfse\ResultadoEvento;
use App\Jobs\Nota\GerarDanfseJob;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Repositories\Nota\Contracts\NotaFiscalRepositoryInterface;
use App\Services\Midia\MidiaService;
use App\Services\Nfse\EmissaoDpsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * RN6: cancela por evento na Sefin, na própria requisição (a Sefin responde na hora).
 * Recusa ou falta de resposta não mudam a nota; quem decide o prazo é a Sefin (A5).
 */
final readonly class CancelamentoNotaService
{
    public function __construct(
        private NotaFiscalRepositoryInterface $notas,
        private TransicaoNota $transicao,
        private EmissaoDpsService $emissao,
    ) {}

    public function cancelar(User $autor, Empresa $empresa, int $notaId, string $codigoMotivo, string $motivo): NotaFiscal
    {
        $nota = $this->notas->buscarDaEmpresa($empresa, $notaId);
        $this->exigirAutorizada($nota);

        // Dois cliques ou duas pessoas ao mesmo tempo: um pedido por vez à Sefin.
        $trava = Cache::lock("nota-cancelar:{$nota->id}", 90);
        if (!$trava->get()) {
            throw new OperacaoNotaEmAndamentoException;
        }

        try {
            $resultado = $this->emissao->cancelar($empresa, (string) $nota->chave_acesso, $nota->ambiente, $codigoMotivo, $motivo);

            return match ($resultado->situacao) {
                ResultadoEvento::REGISTRADO => $this->registrarCancelamento($autor, $nota, $resultado, $codigoMotivo, $motivo),
                ResultadoEvento::REJEITADO => $this->recusado($autor, $nota, $resultado),
                default => throw new SefinSemRespostaException,
            };
        } finally {
            $trava->release();
        }
    }

    private function registrarCancelamento(User $autor, NotaFiscal $nota, ResultadoEvento $resultado, string $codigoMotivo, string $motivo): NotaFiscal
    {
        $caminho = null;
        if ($resultado->xmlEvento !== null) {
            $caminho = "contas/{$nota->conta_id}/empresas/{$nota->empresa_id}/notas/{$nota->id}/evento-cancelamento.xml";
            Storage::disk(MidiaService::disco())->put($caminho, $resultado->xmlEvento);
        }

        return DB::transaction(function () use ($autor, $nota, $caminho, $codigoMotivo, $motivo): NotaFiscal {
            $travada = $this->notas->travar($nota->id) ?? $nota;
            $cancelada = $this->transicao->aplicar($travada, StatusNotaEnum::CANCELADA, TipoEventoNotaEnum::CANCELADA, [
                'cancelada_em' => now(),
                'cancelada_por' => $autor->id,
                'motivo_cancelamento_codigo' => $codigoMotivo,
                'motivo_cancelamento' => $motivo,
                'evento_cancelamento_caminho' => $caminho,
            ], ['motivo' => $codigoMotivo], $autor->id);

            // PDF de novo, com a tarja de cancelada; o tomador não recebe outro e-mail.
            GerarDanfseJob::dispatch($cancelada->id, enviarEmail: false)->afterCommit();

            return $cancelada;
        });
    }

    private function recusado(User $autor, NotaFiscal $nota, ResultadoEvento $resultado): never
    {
        $this->notas->registrarEvento($nota, TipoEventoNotaEnum::CANCELAMENTO_RECUSADO, $nota->status, $nota->status, [
            'codigos' => array_map(fn (ErroSefin $e) => $e->codigo, $resultado->erros),
        ], $autor->id);

        throw new CancelamentoRecusadoException(implode(' ', array_map(fn (ErroSefin $e) => rtrim($e->descricao, '.').'.', $resultado->erros)));
    }

    private function exigirAutorizada(NotaFiscal $nota): void
    {
        if ($nota->status !== StatusNotaEnum::AUTORIZADA) {
            throw new TransicaoInvalidaException($nota->status, StatusNotaEnum::CANCELADA);
        }
    }
}
