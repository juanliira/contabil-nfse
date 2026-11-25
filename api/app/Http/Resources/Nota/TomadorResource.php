<?php

declare(strict_types=1);

namespace App\Http\Resources\Nota;

use App\Models\Tomador;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tomador */
class TomadorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $e = $this->endereco;
        $ultima = $this->relationLoaded('ultimaNota') ? $this->getRelation('ultimaNota') : null;

        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'documento' => $this->documento,
            'nome' => $this->nome,
            'email' => $this->email,
            'endereco' => $e === null ? null : [
                'municipioIbge' => $e['municipio_ibge'] ?? null,
                'cep' => $e['cep'] ?? null,
                'logradouro' => $e['logradouro'] ?? null,
                'numero' => $e['numero'] ?? null,
                'bairro' => $e['bairro'] ?? null,
                'complemento' => $e['complemento'] ?? null,
            ],
            'ultimoUsoEm' => $this->ultimo_uso_em?->toIso8601String(),
            // Sugestão da tela de emissão (M4): valor e descrição da última nota para ele.
            'ultimaNota' => $ultima === null ? null : [
                'valorServico' => (string) $ultima->valor_servico,
                'descricao' => $ultima->descricao,
                'atividadeId' => $ultima->atividade_id,
            ],
        ];
    }
}
