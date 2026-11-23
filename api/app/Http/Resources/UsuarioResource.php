<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'nome' => $this->name,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'status' => $this->status->value,
            'papel' => $this->roles->first()?->name,
            'emailVerificado' => $this->email_verified_at !== null,
            // Só se está ativa; segredo e códigos nunca saem da API.
            'duasEtapasAtiva' => $this->temDuasEtapas(),
            'criadoEm' => $this->created_at,
            'atualizadoEm' => $this->updated_at,
        ];
    }
}
