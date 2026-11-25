<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Empresa\AnexoSimplesEnum;
use App\Enums\Empresa\RegimeTributarioEnum;
use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Empresa cliente do escritório (ESPECIFICACAO M2).
 *
 * @property int $id
 * @property int $conta_id
 * @property string $cnpj Só dígitos
 * @property string $razao_social
 * @property ?string $nome_fantasia
 * @property ?string $inscricao_municipal
 * @property ?string $municipio_ibge
 * @property ?string $municipio_nome
 * @property ?string $uf
 * @property ?array<string, string|null> $endereco
 * @property RegimeTributarioEnum $regime
 * @property ?AnexoSimplesEnum $anexo_simples
 * @property string $receita_inicial_12m
 * @property string $serie_dps
 * @property int $proximo_numero_dps
 * @property AmbienteEmissaoEnum $ambiente_emissao
 * @property list<string> $emails_padrao
 * @property bool $ativa
 * @property ?bool $emissor_nacional D15: resposta do convênio no ADN; null = não consultado
 * @property ?Carbon $emissor_nacional_consultado_em
 */
class Empresa extends Model implements Auditable
{
    /** @use HasFactory<EmpresaFactory> */
    use AuditadoNaConta, HasFactory, PertenceAConta;

    protected $table = 'empresas';

    protected $fillable = [
        'conta_id',
        'cnpj',
        'razao_social',
        'nome_fantasia',
        'inscricao_municipal',
        'municipio_ibge',
        'municipio_nome',
        'uf',
        'endereco',
        'regime',
        'anexo_simples',
        'receita_inicial_12m',
        'serie_dps',
        'ambiente_emissao',
        'emails_padrao',
        'ativa',
    ];

    /** A numeração da DPS só muda pela emissão (RN2), nunca por formulário. */
    protected array $auditExclude = ['proximo_numero_dps', 'emissor_nacional_consultado_em'];

    protected function casts(): array
    {
        return [
            'endereco' => 'array',
            'regime' => RegimeTributarioEnum::class,
            'anexo_simples' => AnexoSimplesEnum::class,
            'receita_inicial_12m' => 'decimal:2',
            'proximo_numero_dps' => 'integer',
            'ambiente_emissao' => AmbienteEmissaoEnum::class,
            'emails_padrao' => 'array',
            'ativa' => 'boolean',
            'emissor_nacional' => 'boolean',
            'emissor_nacional_consultado_em' => 'datetime',
        ];
    }

    public function nomeExibicao(): string
    {
        return $this->nome_fantasia ?: $this->razao_social;
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'empresa_usuarios')->withTimestamps()->withPivot('conta_id');
    }

    public function atividades(): HasMany
    {
        return $this->hasMany(Atividade::class);
    }

    public function textos(): HasMany
    {
        return $this->hasMany(TextoDescricao::class);
    }

    public function notas(): HasMany
    {
        return $this->hasMany(NotaFiscal::class);
    }

    public function certificadoAtivo(): HasOne
    {
        return $this->hasOne(Certificado::class)->where('ativo', true);
    }
}
