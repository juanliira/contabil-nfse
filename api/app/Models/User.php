<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Usuario\StatusUsuarioEnum;
use App\Enums\Usuario\TipoUsuarioEnum;
use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property int $conta_id
 * @property TipoUsuarioEnum $tipo
 * @property string $name
 * @property string $email
 * @property ?Carbon $email_verified_at
 * @property ?string $telefone
 * @property StatusUsuarioEnum $status
 * @property ?string $totp_segredo Cifrado pelo cast
 * @property ?Carbon $totp_confirmado_em
 * @property ?int $totp_ultimo_passo
 * @property ?list<string> $codigos_recuperacao HMAC dos códigos, nunca o código
 */
class User extends Authenticatable implements Auditable
{
    /** @use HasFactory<UserFactory> */
    use AuditadoNaConta, HasApiTokens, HasFactory, HasRoles, Notifiable, PertenceAConta, SoftDeletes;

    protected $fillable = [
        'conta_id',
        'tipo',
        'name',
        'email',
        'telefone',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
        'versao_senha',
        'remember_token',
        'totp_segredo',
        'totp_ultimo_passo',
        'codigos_recuperacao',
    ];

    /** Nunca auditar senha nem segredos da verificação em duas etapas. */
    protected array $auditExclude = [
        'password',
        'remember_token',
        'totp_segredo',
        'totp_confirmado_em',
        'totp_ultimo_passo',
        'codigos_recuperacao',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoUsuarioEnum::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => StatusUsuarioEnum::class,
            'totp_segredo' => 'encrypted',
            'totp_confirmado_em' => 'datetime',
            'totp_ultimo_passo' => 'integer',
            'codigos_recuperacao' => 'array',
        ];
    }

    public function estaAtivo(): bool
    {
        return $this->status === StatusUsuarioEnum::ATIVO;
    }

    public function ehDoEscritorio(): bool
    {
        return $this->tipo === TipoUsuarioEnum::ESCRITORIO;
    }

    public function temDuasEtapas(): bool
    {
        return $this->totp_confirmado_em !== null;
    }

    /** Login e reautenticação pedem o código: tem duas etapas e o interruptor geral está ligado. */
    public function pedeCodigoDuasEtapas(): bool
    {
        return config('seguranca.duas_etapas_ativa', true) && $this->temDuasEtapas();
    }

    /** Escritório sem duas etapas ativas não entra nas rotas da conta (ESPECIFICACAO §4.1). */
    public function precisaConfigurarDuasEtapas(): bool
    {
        return $this->tipo->exigeDuasEtapas() && !$this->temDuasEtapas();
    }
}
