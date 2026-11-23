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
        Event::dispatch(new AuditCustom($registro));

        $registro->isCustomEvent = false;
        $registro->auditCustomOld = $registro->auditCustomNew = null;
        $registro->auditEvent = null;
    }
}
