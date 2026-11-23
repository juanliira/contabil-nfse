<?php

declare(strict_types=1);

namespace App\Http\Resources\Empresa;

use App\Models\TextoDescricao;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TextoDescricao */
class TextoDescricaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'texto' => $this->texto,
        ];
    }
}
