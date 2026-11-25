<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Nota\StatusNotaEnum;
use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Nota fiscal (ESPECIFICACAO §7). Status só muda pelo NotaFiscalRepository::transicionar
 * (StatusNotaEnum). A auditoria guarda só o status: valores, tomador e XML não
 * vão para o log (dados fiscais e pessoais).
 *
 * @property int $id
 * @property int $conta_id
 * @property int $empresa_id
 * @property ?int $tomador_id
 * @property ?int $atividade_id
 * @property string $referencia
 * @property StatusNotaEnum $status
 * @property AmbienteEmissaoEnum $ambiente
 * @property string $serie_dps
 * @property int $numero_dps
 * @property string $id_dps
 * @property Carbon $competencia
 * @property string $valor_servico
 * @property string $descricao
 * @property bool $iss_retido
 * @property string $aliquota_efetiva
 * @property string $imposto_estimado
 * @property ?string $valor_liquido
 * @property array<string, mixed> $dados_fiscais
 * @property ?array<string, mixed> $tomador_snapshot
 * @property ?string $chave_acesso
 * @property ?string $numero_nfse
 * @property ?string $xml_caminho
 * @property ?string $pdf_caminho
 * @property ?string $rejeicao_codigo
 * @property ?string $rejeicao_mensagem
 * @property ?list<array{codigo: string, descricao: string, complemento: ?string}> $erros
 * @property ?Carbon $enviada_em
 * @property ?Carbon $proxima_consulta_em
 * @property int $tentativas_consulta
 * @property ?Carbon $autorizada_em
 * @property ?int $emitida_por
 * @property Carbon $created_at
 */
class NotaFiscal extends Model implements Auditable
{
    use AuditadoNaConta, PertenceAConta;

    protected $table = 'notas_fiscais';

    protected $fillable = [
        'conta_id', 'empresa_id', 'tomador_id', 'atividade_id', 'referencia', 'status', 'ambiente',
        'serie_dps', 'numero_dps', 'id_dps', 'competencia', 'valor_servico', 'descricao', 'iss_retido',
        'aliquota_efetiva', 'imposto_estimado', 'valor_liquido', 'dados_fiscais', 'tomador_snapshot',
        'chave_acesso', 'numero_nfse', 'xml_caminho', 'pdf_caminho', 'rejeicao_codigo', 'rejeicao_mensagem',
        'erros', 'enviada_em', 'proxima_consulta_em', 'tentativas_consulta', 'autorizada_em', 'emitida_por',
    ];

    /** Caminhos do bucket nunca saem em JSON: arquivo só por URL assinada. */
    protected $hidden = ['xml_caminho', 'pdf_caminho'];

    protected array $auditInclude = ['status'];

    protected function casts(): array
    {
        return [
            'status' => StatusNotaEnum::class,
            'ambiente' => AmbienteEmissaoEnum::class,
            'numero_dps' => 'integer',
            'competencia' => 'date',
            'valor_servico' => 'decimal:2',
            'iss_retido' => 'boolean',
            'aliquota_efetiva' => 'decimal:4',
            'imposto_estimado' => 'decimal:2',
            'valor_liquido' => 'decimal:2',
            'dados_fiscais' => 'array',
            'tomador_snapshot' => 'array',
            'erros' => 'array',
            'enviada_em' => 'datetime',
            'proxima_consulta_em' => 'datetime',
            'tentativas_consulta' => 'integer',
            'autorizada_em' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function tomador(): BelongsTo
    {
        return $this->belongsTo(Tomador::class);
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(NotaEvento::class, 'nota_id')->orderBy('id');
    }

    public function emissor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emitida_por');
    }
}
