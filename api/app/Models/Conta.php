<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Conta\StatusContaEnum;
use App\Models\Concerns\AuditadoNaConta;
use Database\Factories\ContaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Tenant: o escritório de contabilidade.
 *
 * @property int $id
 * @property string $external_id
 * @property string $nome
 * @property ?string $cnpj Só dígitos
 * @property ?string $email
 * @property ?string $telefone Só dígitos
 * @property ?string $logo_caminho
 * @property StatusContaEnum $status
 * @property bool $demo
 */
class Conta extends Model implements Auditable
{
    /** @use HasFactory<ContaFactory> */
    use AuditadoNaConta, HasFactory, SoftDeletes;

    protected $table = 'contas';

    protected $fillable = [
        'nome',
        'cnpj',
        'email',
        'telefone',
        'logo_caminho',
        'status',
        'demo',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusContaEnum::class,
            'demo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Conta $conta): void {
            $conta->external_id ??= (string) Str::uuid();
        });
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
