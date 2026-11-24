<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resposta de `GET /api/user`: o front lê daqui o contexto de autorização
 * (`conta.papel` só para exibição, `conta.permissoes` como fonte de verdade).
 *
 * @mixin User
 */
class UsuarioAutenticadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $papelService = app(PapelServiceInterface::class);

        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'nome' => $this->name,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'status' => $this->status->value,
            'emailVerificado' => $this->email_verified_at !== null,
            'duasEtapas' => [
                'ativa' => $this->temDuasEtapas(),
                'obrigatoria' => $this->tipo->exigeDuasEtapas(),
                // Interruptor geral desligado: o front não pede código nem cobra a configuração.
                'suspensa' => !config('seguranca.duas_etapas_ativa', true),
                'codigosRecuperacaoRestantes' => $this->temDuasEtapas() ? count($this->codigos_recuperacao ?? []) : null,
            ],
            'conta' => [
                'externalId' => $this->conta->external_id,
                'nome' => $this->conta->nome,
                'demo' => $this->conta->demo,
                'papel' => $papelService->papelDe($this->resource)?->value,
                'permissoes' => $papelService->permissoesDe($this->resource),
            ],
        ];
    }
}
