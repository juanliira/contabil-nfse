<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Conta;
use OwenIt\Auditing\Auditable;

/**
 * Auditoria do owen-it gravando a conta do registro, para o log ser lido por
 * conta sem depender de o registro auditado ainda existir.
 */
trait AuditadoNaConta
{
    use Auditable;

    public function transformAudit(array $data): array
    {
        $data['conta_id'] = $this instanceof Conta ? $this->getKey() : $this->getAttribute('conta_id');

        return $data;
    }
}
