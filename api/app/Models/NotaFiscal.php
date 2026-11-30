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
 * @property ?Carbon $email_enviado_em
 * @property ?Carbon $email_envio_iniciado_em
 * @property ?string $evento_substituicao_caminho
 * @property ?Carbon $recuperar_evento_substituicao_em
 * @property ?Carbon $cancelada_em
 * @property ?int $cancelada_por
 * @property ?string $motivo_cancelamento_codigo
 * @property ?string $motivo_cancelamento
 * @property ?string $evento_cancelamento_caminho
 * @property ?int $substitui_nota_id
 * @property ?string $dps_hash
 * @property ?string $dps_hash_anterior
 * @property bool $bloquear_reenvio
 * @property ?string $correcao_im_dps
 * @property ?Carbon $primeiro_envio_em
 * @property ?array{pedido: string, autor: int, codigo?: string, motivo?: string} $cancelamento_pendente
 * @property ?Carbon $reconciliar_cancelamento_em
 * @property ?Carbon $recuperar_xml_em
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
        'erros', 'enviada_em', 'proxima_consulta_em', 'tentativas_consulta', 'autorizada_em', 'emitida_por', 'email_enviado_em',
        'cancelada_em', 'cancelada_por', 'motivo_cancelamento_codigo', 'motivo_cancelamento', 'evento_cancelamento_caminho', 'substitui_nota_id', 'agendamento_id',
    ];

    /** Caminhos do bucket nunca saem em JSON: arquivo só por URL assinada. */
    protected $hidden = ['xml_caminho', 'pdf_caminho', 'evento_cancelamento_caminho', 'evento_substituicao_caminho', 'cancelamento_pendente', 'dps_hash', 'dps_hash_anterior'];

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
            'email_enviado_em' => 'datetime',
            'email_envio_iniciado_em' => 'datetime',
            'cancelada_em' => 'datetime',
            'primeiro_envio_em' => 'datetime',
            'bloquear_reenvio' => 'boolean',
            'cancelamento_pendente' => 'array',
            'reconciliar_cancelamento_em' => 'datetime',
            'recuperar_xml_em' => 'datetime',
            'recuperar_evento_substituicao_em' => 'datetime',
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

    public function substituida(): BelongsTo
    {
        return $this->belongsTo(self::class, 'substitui_nota_id');
    }

    public function emissor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emitida_por');
    }
}
