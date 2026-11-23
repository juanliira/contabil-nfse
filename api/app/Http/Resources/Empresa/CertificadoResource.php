<?php

declare(strict_types=1);

namespace App\Http\Resources\Empresa;

use App\Models\Certificado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Só metadados. Senha, arquivo e chave nunca saem por aqui (RN12: só pelas
 * rotas de revelar e baixar, com reautenticação).
 *
 * @mixin Certificado
 */
class CertificadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'titular' => $this->titular,
            'cnpjTitular' => $this->cnpj_titular,
            'emissor' => $this->emissor,
            'numeroSerie' => $this->numero_serie,
            'validoDe' => $this->valido_de->toIso8601String(),
            'validoAte' => $this->valido_ate->toIso8601String(),
            'vencido' => $this->estaVencido(),
            'diasParaVencer' => $this->diasParaVencer(),
            'enviadoEm' => $this->created_at?->toIso8601String(),
        ];
    }
}
