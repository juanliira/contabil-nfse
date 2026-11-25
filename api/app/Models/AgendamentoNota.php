<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Models\Concerns\AuditadoNaConta;
use App\Models\Concerns\PertenceAConta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use OwenIt\Auditing\Contracts\Auditable;

class AgendamentoNota extends Model implements Auditable
{
    use AuditadoNaConta, PertenceAConta;

    protected array $auditInclude = ['ambiente', 'dia_do_mes', 'inicio', 'fim', 'pausado_em'];

    protected $table = 'agendamentos_nota';

    protected $fillable = [
        'conta_id', 'empresa_id', 'autor_id', 'referencia', 'ambiente', 'cnpj', 'pedido',
        'dia_do_mes', 'inicio', 'fim', 'proxima_emissao', 'ultima_competencia', 'pausado_em', 'falha',
    ];

    protected $hidden = ['pedido', 'cnpj'];

    protected function casts(): array
    {
        return [
            'ambiente' => AmbienteEmissaoEnum::class,
            'pedido' => 'array',
            'dia_do_mes' => 'integer',
            'inicio' => 'immutable_date',
            'fim' => 'immutable_date',
            'proxima_emissao' => 'immutable_date',
            'ultima_competencia' => 'immutable_date',
            'pausado_em' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function ultimaNota(): HasOne
    {
        return $this->hasOne(NotaFiscal::class, 'agendamento_id')->latestOfMany();
    }
}
