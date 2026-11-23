<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Sem escopo de conta de propósito: o registro nasce antes de existir contexto
 * (login) e é de uso interno (guarda legal), nunca lido pela API.
 *
 * @property int $id
 * @property int|null $conta_id
 * @property int|null $user_id
 * @property string|null $email_tentado
 * @property string $evento
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon $criado_em
 */
class RegistroAcesso extends Model
{
    public const LOGIN = 'login';

    public const FALHA = 'falha';

    public const LOGOUT = 'logout';

    public const DUAS_ETAPAS_FALHA = 'duas_etapas_falha';

    public const REAUTENTICACAO = 'reautenticacao';

    public const REAUTENTICACAO_FALHA = 'reautenticacao_falha';

    protected $table = 'registros_acesso';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['criado_em' => 'datetime'];
    }
}
