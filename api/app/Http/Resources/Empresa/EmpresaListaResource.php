<?php

declare(strict_types=1);

namespace App\Http\Resources\Empresa;

use App\Models\Empresa;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Empresa */
class EmpresaListaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pendencias = app(EmpresaServiceInterface::class)->pendencias($this->resource);
        $certificado = $this->certificadoAtivo;

        return [
            'id' => $this->id,
            'cnpj' => $this->cnpj,
            'razaoSocial' => $this->razao_social,
            'nomeExibicao' => $this->nomeExibicao(),
            'municipioNome' => $this->municipio_nome,
            'uf' => $this->uf,
            'anexoSimples' => $this->anexo_simples?->value,
            'ambienteEmissao' => $this->ambiente_emissao->value,
            'ativa' => $this->ativa,
            'certificado' => $certificado === null ? null : [
                'validoAte' => $certificado->valido_ate->toIso8601String(),
                'vencido' => $certificado->estaVencido(),
                'diasParaVencer' => $certificado->diasParaVencer(),
            ],
            'pendencias' => $pendencias,
            'podeEmitir' => $pendencias === [] && $this->ativa,
        ];
    }
}
