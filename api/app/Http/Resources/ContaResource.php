<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Conta;
use App\Services\Midia\Contracts\MidiaServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Conta */
class ContaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'externalId' => $this->external_id,
            'nome' => $this->nome,
            'cnpj' => $this->cnpj,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'logoUrl' => $this->logo_caminho !== null ? app(MidiaServiceInterface::class)->url($this->logo_caminho) : null,
            'status' => $this->status->value,
            'demo' => $this->demo,
            'criadoEm' => $this->created_at,
            'atualizadoEm' => $this->updated_at,
        ];
    }
}
