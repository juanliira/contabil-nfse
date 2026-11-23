<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Conta;
use App\Support\Tenancy\ContextoConta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isolamento por conta (ESPECIFICACAO §4.6). Com uma conta no contexto, toda
 * consulta do model é filtrada por `conta_id` e todo registro novo nasce nela.
 * Sem contexto (login, jobs, comandos) o filtro não se aplica: quem chama é
 * responsável por filtrar explicitamente.
 */
trait PertenceAConta
{
    public static function bootPertenceAConta(): void
    {
        static::addGlobalScope('conta', function (Builder $builder): void {
            $contaId = app(ContextoConta::class)->contaId();

            if ($contaId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('conta_id'), $contaId);
            }
        });

        static::creating(function ($model): void {
            if ($model->conta_id === null) {
                $model->conta_id = app(ContextoConta::class)->contaId();
            }
        });
    }

    public function conta(): BelongsTo
    {
        return $this->belongsTo(Conta::class);
    }
}
