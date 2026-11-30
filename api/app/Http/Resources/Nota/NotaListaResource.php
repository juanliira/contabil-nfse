<?php

declare(strict_types=1);

namespace App\Http\Resources\Nota;

use App\Models\NotaFiscal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NotaFiscal */
class NotaListaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tomador = $this->tomador_snapshot;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'ambiente' => $this->ambiente->value,
            'numeroNfse' => $this->numero_nfse,
            'numeroDps' => $this->numero_dps,
            'competencia' => $this->competencia->toDateString(),
            'valorServico' => (string) $this->valor_servico,
            'tomador' => $tomador === null ? null : ['nome' => $tomador['nome']],
            'empresa' => $this->whenLoaded('empresa', fn () => [
                'id' => $this->empresa->id,
                'nome' => $this->empresa->nomeExibicao(),
            ]),
        ];
    }
}
