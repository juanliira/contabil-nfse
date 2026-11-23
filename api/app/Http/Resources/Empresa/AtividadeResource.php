<?php

declare(strict_types=1);

namespace App\Http\Resources\Empresa;

use App\Models\Atividade;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Atividade */
class AtividadeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigoTributacaoNacional' => $this->codigo_tributacao_nacional,
            'itemListaServico' => $this->item_lista_servico,
            'cnae' => $this->cnae,
            'nbs' => $this->nbs,
            'descricao' => $this->descricao,
            'padrao' => $this->padrao,
        ];
    }
}
