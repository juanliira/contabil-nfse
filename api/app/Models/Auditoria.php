<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\PertenceAConta;
use OwenIt\Auditing\Models\Audit;

/**
 * Registro do log de auditoria (tabela `audits` do owen-it) com escopo de conta.
 *
 * @property int $id
 * @property int|null $conta_id
 * @property string $event
 * @property string $auditable_type
 * @property int $auditable_id
 * @property array|null $old_values
 * @property array|null $new_values
 * @property int|null $user_id
 * @property string|null $ip_address
 */
class Auditoria extends Audit
{
    use PertenceAConta;

    protected $table = 'audits';
}
