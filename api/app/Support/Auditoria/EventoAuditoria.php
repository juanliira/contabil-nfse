<?php

declare(strict_types=1);

namespace App\Support\Auditoria;

use App\Enums\Auditoria\AcaoAuditoriaEnum;
use Illuminate\Support\Facades\Event;
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Events\AuditCustom;

/**
 * Registra no log um fato que não é alteração de coluna (troca de papel, senha
 * do certificado revelada...). Nunca passe segredo em `$antes`/`$depois`.
 *
 * Grava também em comando e fila (`audit.console` desligado só vale para as
 * alterações automáticas de coluna): o uso do certificado numa emissão em fila
 * precisa ficar registrado (ESPECIFICACAO §8).
 */
final class EventoAuditoria
{
    /**
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $depois
     */
    public static function registrar(Auditable $registro, AcaoAuditoriaEnum $acao, array $antes = [], array $depois = []): void
    {
        $registro->auditEvent = $acao->value;
        $registro->isCustomEvent = true;
        $registro->auditCustomOld = $antes;
        $registro->auditCustomNew = $depois;
        $console = config('audit.console');
        config(['audit.console' => true]);

        try {
            Event::dispatch(new AuditCustom($registro));
        } finally {
            config(['audit.console' => $console]);
        }

        $registro->isCustomEvent = false;
        $registro->auditCustomOld = $registro->auditCustomNew = null;
        $registro->auditEvent = null;
    }
}
