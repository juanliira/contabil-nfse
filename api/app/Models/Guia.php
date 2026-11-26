<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Guia\SituacaoGuiaEnum;
use App\Enums\Guia\TipoGuiaEnum;
use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Guia de imposto (ESPECIFICACAO M6, §7.5). A situação é derivada pela data,
 * nunca gravada. O caminho do arquivo não sai em JSON nem na auditoria.
 *
 * @property int $id
 * @property int $conta_id
 * @property int $empresa_id
 * @property TipoGuiaEnum $tipo
 * @property Carbon $competencia
 * @property Carbon $vencimento
 * @property string $valor
 * @property ?string $codigo_barras
 * @property string $arquivo_caminho
 * @property ?Carbon $paga_em
 * @property ?int $paga_por
 * @property ?int $enviada_por
 * @property Carbon $created_at
 */
class Guia extends Model implements Auditable
{
    use AuditadoNaConta, PertenceAConta;

    protected $table = 'guias';

    protected $fillable = ['conta_id', 'empresa_id', 'tipo', 'competencia', 'vencimento', 'valor', 'codigo_barras', 'arquivo_caminho', 'paga_em', 'paga_por', 'enviada_por'];

    protected $hidden = ['arquivo_caminho'];

    protected array $auditExclude = ['arquivo_caminho'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoGuiaEnum::class,
            'competencia' => 'date',
            'vencimento' => 'date',
            'valor' => 'decimal:2',
            'paga_em' => 'date',
        ];
    }

    public function situacao(?CarbonImmutable $hoje = null): SituacaoGuiaEnum
    {
        $hoje ??= CarbonImmutable::now((string) config('app.timezone'))->startOfDay();

        return match (true) {
            $this->paga_em !== null => SituacaoGuiaEnum::PAGA,
            $this->vencimento->lt($hoje) => SituacaoGuiaEnum::ATRASADA,
            default => SituacaoGuiaEnum::A_VENCER,
        };
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function pagador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paga_por');
    }
}
