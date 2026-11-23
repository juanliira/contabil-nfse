<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Certificado A1 (ESPECIFICACAO §8). Os campos cifrados nunca saem do model:
 * `$hidden` e `$auditExclude` garantem que não vão para JSON nem para o log.
 *
 * @property int $id
 * @property int $conta_id
 * @property int $empresa_id
 * @property string $arquivo_caminho
 * @property string $senha_cifrada
 * @property string $chave_dados_cifrada
 * @property string $cnpj_titular
 * @property string $titular
 * @property ?string $emissor
 * @property string $numero_serie
 * @property Carbon $valido_de
 * @property Carbon $valido_ate
 * @property ?int $enviado_por
 * @property bool $ativo
 * @property ?Carbon $substituido_em
 * @property ?int $ultimo_aviso_dias
 */
class Certificado extends Model implements Auditable
{
    use AuditadoNaConta, PertenceAConta;

    private const SECRETOS = ['arquivo_caminho', 'senha_cifrada', 'chave_dados_cifrada'];

    protected $table = 'certificados';

    protected $fillable = [
        'conta_id',
        'empresa_id',
        'arquivo_caminho',
        'senha_cifrada',
        'chave_dados_cifrada',
        'cnpj_titular',
        'titular',
        'emissor',
        'numero_serie',
        'valido_de',
        'valido_ate',
        'enviado_por',
        'ativo',
        'substituido_em',
        'ultimo_aviso_dias',
    ];

    protected $hidden = self::SECRETOS;

    protected array $auditExclude = [...self::SECRETOS, 'ultimo_aviso_dias'];

    protected function casts(): array
    {
        return [
            'valido_de' => 'datetime',
            'valido_ate' => 'datetime',
            'ativo' => 'boolean',
            'substituido_em' => 'datetime',
            'ultimo_aviso_dias' => 'integer',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function estaVencido(): bool
    {
        return $this->valido_ate->isPast();
    }

    /** Dias inteiros até vencer, no fuso do sistema (negativo se já venceu). */
    public function diasParaVencer(): int
    {
        $fuso = (string) config('app.timezone');

        return (int) now($fuso)->startOfDay()->diffInDays($this->valido_ate->copy()->timezone($fuso)->startOfDay(), false);
    }
}
