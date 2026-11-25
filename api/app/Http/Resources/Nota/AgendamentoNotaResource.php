<?php

declare(strict_types=1);

namespace App\Http\Resources\Nota;

use App\Enums\Nota\StatusNotaEnum;
use App\Models\AgendamentoNota;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AgendamentoNota */
class AgendamentoNotaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $nota = $this->ultimaNota;
        $falha = $this->falha;
        if ($falha === null && $nota !== null && $nota->competencia->toDateString() === $this->ultima_competencia?->toDateString()) {
            $falha = match ($nota->status) {
                StatusNotaEnum::REJEITADA => $nota->rejeicao_mensagem ?? 'A Sefin recusou a emissão.',
                StatusNotaEnum::INCERTA => $nota->proxima_consulta_em === null ? 'A Sefin ainda não confirmou a emissão.' : null,
                default => null,
            };
        }

        return [
            'id' => $this->id,
            'empresaId' => $this->empresa_id,
            'empresaNome' => $this->empresa->nomeExibicao(),
            'ambiente' => $this->ambiente->value,
            'valor' => $this->pedido['valor'],
            'descricao' => $this->pedido['descricao'],
            'tomadorNome' => $this->pedido['tomador']['nome'] ?? null,
            'diaDoMes' => $this->dia_do_mes,
            'inicio' => $this->inicio->toDateString(),
            'fim' => $this->fim?->toDateString(),
            'proximaEmissao' => $this->proxima_emissao?->toDateString(),
            'pausado' => $this->pausado_em !== null,
            'falha' => $falha,
            'ultimaNotaId' => $nota?->id,
            'ultimaNotaStatus' => $nota?->status->value,
        ];
    }
}
