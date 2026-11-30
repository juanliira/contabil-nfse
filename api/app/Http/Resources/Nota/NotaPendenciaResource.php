<?php

declare(strict_types=1);

namespace App\Http\Resources\Nota;

use App\Models\NotaFiscal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NotaFiscal */
class NotaPendenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'empresa' => ['id' => $this->empresa->id, 'nome' => $this->empresa->nomeExibicao()],
            'codigoRejeicao' => $this->rejeicao_codigo,
        ];
    }
}
