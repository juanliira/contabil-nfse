<?php

declare(strict_types=1);

namespace App\Jobs\Nota;

use App\Services\Nota\EnvioNotaService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Envia uma nota (RN5). Recebe só o id: nada de certificado, tomador ou valor
 * na fila. Sem novas tentativas automáticas: quem decide reenvio é a RN4.
 */
class EmitirNotaJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const int TEMPO_LIMITE = 180;

    public int $tries = 1;

    public int $timeout = self::TEMPO_LIMITE;

    /**
     * O lock de "único" expira: se o job se perder (worker morto), a rede de segurança
     * de notas:consultar-incertas consegue pôr a nota na fila de novo.
     */
    public int $uniqueFor = 240;

    public function __construct(public readonly int $notaId) {}

    public function uniqueId(): string
    {
        return (string) $this->notaId;
    }

    public function handle(EnvioNotaService $envio): void
    {
        $envio->enviar($this->notaId);
    }
}
