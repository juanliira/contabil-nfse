<?php

declare(strict_types=1);

namespace App\Http\Resources\Nota;

use App\Services\Fiscal\EstimativaImposto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EstimativaImposto */
class EstimativaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'anexo' => $this->anexo,
            'faixa' => $this->faixa,
            'receitaBruta12Meses' => $this->receitaBruta12Meses,
            'aliquotaEfetiva' => $this->aliquotaEfetiva,
            'impostoEstimado' => $this->imposto,
            'partilha' => $this->partilha,
            'cppForaDoDas' => $this->cppForaDoDas,
            'acimaDoLimite' => $this->acimaDoLimite,
        ];
    }
}
