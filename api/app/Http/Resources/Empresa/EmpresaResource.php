<?php

declare(strict_types=1);

namespace App\Http\Resources\Empresa;

use App\Models\Empresa;
use Illuminate\Http\Request;

/**
 * Empresa com a configuração fiscal, o resumo do certificado e as pendências
 * para emitir (RN1). `clientes` só vem quando carregado (quem gerencia a empresa).
 *
 * @mixin Empresa
 */
class EmpresaResource extends EmpresaListaResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'nomeFantasia' => $this->nome_fantasia,
            'inscricaoMunicipal' => $this->inscricao_municipal,
            'municipioIbge' => $this->municipio_ibge,
            'endereco' => $this->endereco,
            'regime' => $this->regime->value,
            'receitaInicial12m' => $this->receita_inicial_12m,
            'serieDps' => $this->serie_dps,
            'proximoNumeroDps' => $this->proximo_numero_dps,
            'emailsPadrao' => $this->emails_padrao ?? [],
            'certificado' => $this->certificadoAtivo ? CertificadoResource::make($this->certificadoAtivo) : null,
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
