<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Serviço que a empresa presta, com a tributação já resolvida pelo escritório.
 *
 * @property int $id
 * @property int $conta_id
 * @property int $empresa_id
 * @property string $codigo_tributacao_nacional
 * @property string $item_lista_servico
 * @property ?string $cnae
 * @property ?string $nbs
 * @property string $descricao
 * @property bool $padrao
 */
class Atividade extends Model implements Auditable
{
    use AuditadoNaConta, PertenceAConta;

    protected $table = 'atividades';

    protected $fillable = [
        'conta_id',
        'empresa_id',
        'codigo_tributacao_nacional',
        'item_lista_servico',
        'cnae',
        'nbs',
        'descricao',
        'padrao',
    ];

    protected function casts(): array
    {
        return ['padrao' => 'boolean'];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
