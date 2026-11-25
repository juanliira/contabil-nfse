<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Nota\TipoEventoNotaEnum;
use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Linha do tempo da nota. `detalhe` leva só códigos e situação, nunca dado
 * do tomador, valor ou XML.
 *
 * @property int $id
 * @property int $conta_id
 * @property int $nota_id
 * @property TipoEventoNotaEnum $tipo
 * @property ?StatusNotaEnum $status_anterior
 * @property ?StatusNotaEnum $status_novo
 * @property ?array<string, mixed> $detalhe
 * @property ?int $user_id
 * @property Carbon $created_at
 */
class NotaEvento extends Model
{
    use PertenceAConta;

    public const UPDATED_AT = null;

    protected $table = 'nota_eventos';

    protected $fillable = ['conta_id', 'nota_id', 'tipo', 'status_anterior', 'status_novo', 'detalhe', 'user_id'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoEventoNotaEnum::class,
            'status_anterior' => StatusNotaEnum::class,
            'status_novo' => StatusNotaEnum::class,
            'detalhe' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
