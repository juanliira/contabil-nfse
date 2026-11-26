<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Guia\CategoriaDocumentoEnum;
use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Documento da empresa ou recibo de pró-labore (ESPECIFICACAO M7, §7.5).
 *
 * @property int $id
 * @property int $conta_id
 * @property int $empresa_id
 * @property CategoriaDocumentoEnum $categoria
 * @property string $nome
 * @property ?Carbon $competencia
 * @property string $arquivo_caminho
 * @property string $tipo_arquivo
 * @property int $tamanho
 * @property ?int $enviado_por
 * @property Carbon $created_at
 */
class Documento extends Model implements Auditable
{
    use AuditadoNaConta, PertenceAConta;

    protected $table = 'documentos';

    protected $fillable = ['conta_id', 'empresa_id', 'categoria', 'nome', 'competencia', 'arquivo_caminho', 'tipo_arquivo', 'tamanho', 'enviado_por'];

    protected $hidden = ['arquivo_caminho'];

    protected array $auditExclude = ['arquivo_caminho'];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaDocumentoEnum::class,
            'competencia' => 'date',
            'tamanho' => 'integer',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
