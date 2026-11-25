<?php

declare(strict_types=1);

namespace App\Jobs\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Models\NotaFiscal;
use App\Services\Nota\DocumentosNotaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * PDF da nota autorizada (D17), separado do envio: o gerador fora do ar não
 * atrasa nem desfaz a autorização. Pode repetir: gerar de novo é inofensivo.
 */
class GerarDanfseJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(public readonly int $notaId, public readonly bool $enviarEmail = true) {}

    public function handle(DocumentosNotaService $documentos): void
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->find($this->notaId);
        if ($nota === null || !in_array($nota->status, [StatusNotaEnum::AUTORIZADA, StatusNotaEnum::CANCELADA, StatusNotaEnum::SUBSTITUIDA], true)) {
            return;
        }

        $documentos->gerarPdf($nota);
        $this->seguirParaOEmail($nota->refresh());
    }

    /** Sem PDF depois de todas as tentativas, o tomador recebe ao menos o XML. */
    public function failed(): void
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->find($this->notaId);
        if ($nota !== null) {
            $this->seguirParaOEmail($nota);
        }
    }

    private function seguirParaOEmail(NotaFiscal $nota): void
    {
        if ($this->enviarEmail && $nota->status === StatusNotaEnum::AUTORIZADA && $nota->email_enviado_em === null) {
            EnviarNotaPorEmailJob::dispatch($nota->id);
        }
    }
}
