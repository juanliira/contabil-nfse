<?php

declare(strict_types=1);

namespace App\Http\Resources\Documento;

use App\Models\Documento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Documento */
class DocumentoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'categoria' => $this->categoria->value,
            'categoriaRotulo' => $this->categoria->rotulo(),
            'nome' => $this->nome,
            'competencia' => $this->competencia?->format('Y-m'),
            'tipoArquivo' => $this->tipo_arquivo,
            'tamanho' => $this->tamanho,
            'criadoEm' => $this->created_at->toIso8601String(),
        ];
    }
}
