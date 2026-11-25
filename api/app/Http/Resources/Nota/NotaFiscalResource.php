<?php

declare(strict_types=1);

namespace App\Http\Resources\Nota;

use App\Models\NotaFiscal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NotaFiscal */
class NotaFiscalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fiscal = $this->dados_fiscais;
        $tomador = $this->tomador_snapshot;

        return [
            'id' => $this->id,
            'referencia' => $this->referencia,
            'status' => $this->status->value,
            'statusRotulo' => $this->status->rotulo(),
            'ambiente' => $this->ambiente->value,
            'numeroNfse' => $this->numero_nfse,
            'chaveAcesso' => $this->chave_acesso,
            'serieDps' => $this->serie_dps,
            'numeroDps' => $this->numero_dps,
            'competencia' => $this->competencia->toDateString(),
            'valorServico' => (string) $this->valor_servico,
            'impostoEstimado' => (string) $this->imposto_estimado,
            'aliquotaEfetiva' => (string) $this->aliquota_efetiva,
            'valorLiquido' => $this->valor_liquido !== null ? (string) $this->valor_liquido : null,
            'descricao' => $this->descricao,
            'issRetido' => $this->iss_retido,
            'tomador' => $tomador === null ? null : [
                'tipo' => $tomador['tipo'],
                'documento' => $tomador['documento'],
                'nome' => $tomador['nome'],
                'email' => $tomador['email'] ?? null,
            ],
            'atividade' => [
                'id' => $this->atividade_id,
                'codigoTributacaoNacional' => $fiscal['codigo_tributacao_nacional'] ?? null,
                'itemListaServico' => $fiscal['item_lista_servico'] ?? null,
                'descricao' => $fiscal['atividade_descricao'] ?? null,
            ],
            'rejeicao' => $this->rejeicao_codigo === null ? null : [
                'codigo' => $this->rejeicao_codigo,
                'mensagem' => $this->rejeicao_mensagem,
                'erros' => $this->erros ?? [],
            ],
            'temXml' => $this->xml_caminho !== null,
            'autorizadaEm' => $this->autorizada_em?->toIso8601String(),
            'criadaEm' => $this->created_at->toIso8601String(),
            'eventos' => $this->whenLoaded('eventos', fn () => $this->eventos->map(fn ($e) => [
                'tipo' => $e->tipo->value,
                'rotulo' => $e->tipo->rotulo(),
                'statusNovo' => $e->status_novo?->value,
                'detalhe' => $e->detalhe,
                'por' => $e->autor?->name,
                'em' => $e->created_at->toIso8601String(),
            ])->values()),
        ];
    }
}
