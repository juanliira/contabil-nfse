<?php

declare(strict_types=1);

namespace App\Http\Resources\Guia;

use App\Models\Guia;
use App\Support\Fiscal\CodigoBarrasGuia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Guia */
class GuiaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $situacao = $this->situacao();

        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'tipoRotulo' => $this->tipo->rotulo(),
            'competencia' => $this->competencia->format('Y-m'),
            'vencimento' => $this->vencimento->toDateString(),
            'valor' => (string) $this->valor,
            'codigoBarras' => $this->codigo_barras,
            // null = formato sem DV de bloco para conferir; false = confira antes de pagar (A16).
            'codigoConfere' => $this->codigo_barras === null ? null : CodigoBarrasGuia::digitosDeBlocoConferem($this->codigo_barras),
            'situacao' => $situacao->value,
            'situacaoRotulo' => $situacao->rotulo(),
            'pagaEm' => $this->paga_em?->toDateString(),
            'pagaPor' => $this->whenLoaded('pagador', fn () => $this->pagador?->name),
            'empresa' => $this->whenLoaded('empresa', fn () => ['id' => $this->empresa->id, 'nome' => $this->empresa->nomeExibicao(), 'cnpj' => $this->empresa->cnpj]),
            'criadaEm' => $this->created_at->toIso8601String(),
        ];
    }
}
