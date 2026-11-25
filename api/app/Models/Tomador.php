<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Nota\TipoTomadorEnum;
use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Para quem a empresa presta serviço. Guardado por documento para reaproveitar
 * ("emitir de novo para"). A nota guarda a própria cópia (RN9).
 *
 * @property int $id
 * @property int $conta_id
 * @property int $empresa_id
 * @property TipoTomadorEnum $tipo
 * @property string $documento Só dígitos
 * @property string $nome
 * @property ?string $email
 * @property ?array<string, string|null> $endereco
 * @property ?Carbon $ultimo_uso_em
 */
class Tomador extends Model
{
    use PertenceAConta;

    protected $table = 'tomadores';

    protected $fillable = ['conta_id', 'empresa_id', 'tipo', 'documento', 'nome', 'email', 'endereco', 'ultimo_uso_em'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoTomadorEnum::class,
            'endereco' => 'array',
            'ultimo_uso_em' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
