<?php

declare(strict_types=1);

namespace App\Jobs\Nota;

use App\Services\Nota\CancelamentoNotaService;
use App\Services\Nota\EnvioNotaService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ReconciliarDocumentosNotaJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = EmitirNotaJob::TEMPO_LIMITE;

    public int $uniqueFor = 240;

    public function __construct(public readonly int $notaId) {}

    public function uniqueId(): string
    {
        return (string) $this->notaId;
    }

    public function handle(CancelamentoNotaService $cancelamento, EnvioNotaService $envio): void
    {
        $cancelamento->reconciliar($this->notaId);
        $envio->recuperarXml($this->notaId);
        $envio->recuperarEventoSubstituicao($this->notaId);
    }
}
