<?php

declare(strict_types=1);

namespace App\Http\Resources\Empresa;

use App\Models\Empresa;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Empresa com a configuração fiscal, o resumo do certificado e as pendências
 * para emitir (RN1). `clientes` só vem quando carregado (quem gerencia a empresa).
 *
 * @mixin Empresa
 */
class EmpresaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pendencias = app(EmpresaServiceInterface::class)->pendencias($this->resource);

        return [
            'id' => $this->id,
            'cnpj' => $this->cnpj,
            'razaoSocial' => $this->razao_social,
            'nomeFantasia' => $this->nome_fantasia,
            'nomeExibicao' => $this->nomeExibicao(),
            'inscricaoMunicipal' => $this->inscricao_municipal,
            'municipioIbge' => $this->municipio_ibge,
            'municipioNome' => $this->municipio_nome,
            'uf' => $this->uf,
            'endereco' => $this->endereco,
            'regime' => $this->regime->value,
            'anexoSimples' => $this->anexo_simples?->value,
            'receitaInicial12m' => $this->receita_inicial_12m,
            'serieDps' => $this->serie_dps,
            'proximoNumeroDps' => $this->proximo_numero_dps,
            'ambienteEmissao' => $this->ambiente_emissao->value,
            'emailsPadrao' => $this->emails_padrao ?? [],
            'ativa' => $this->ativa,
            'certificado' => $this->certificadoAtivo ? CertificadoResource::make($this->certificadoAtivo) : null,
            'pendencias' => $pendencias,
            'podeEmitir' => $pendencias === [] && $this->ativa,
            'clientes' => $this->whenLoaded('usuarios', fn () => $this->usuarios->map(fn ($u) => [
                'id' => $u->id,
                'nome' => $u->name,
                'email' => $u->email,
                'status' => $u->status->value,
            ])->values()),
            'criadoEm' => $this->created_at?->toIso8601String(),
        ];
    }
}
