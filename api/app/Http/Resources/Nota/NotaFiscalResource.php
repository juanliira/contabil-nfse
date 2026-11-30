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
            'municipioPrestacaoIbge' => isset($fiscal['municipio_prestacao']) ? (string) $fiscal['municipio_prestacao'] : null,
            'cancelamentoPendente' => $this->cancelamento_pendente !== null,
            'recuperandoXml' => $this->recuperar_xml_em !== null,
            'cancelamento' => $this->cancelada_em === null ? null : [
                'em' => $this->cancelada_em->toIso8601String(),
                'codigoMotivo' => $this->motivo_cancelamento_codigo,
                'motivo' => $this->motivo_cancelamento,
            ],
            'substituiNotaId' => $this->substitui_nota_id,
            'temXml' => $this->xml_caminho !== null,
            // PDF sai do XML (gerado na hora se ainda não existir).
            'temPdf' => $this->xml_caminho !== null,
            'emailEnvioIncerto' => $this->email_envio_iniciado_em !== null && $this->email_enviado_em === null,
            'emailEnviadoEm' => $this->email_enviado_em?->toIso8601String(),
            'autorizadaEm' => $this->autorizada_em?->toIso8601String(),
            'criadaEm' => $this->created_at->toIso8601String(),
            'empresa' => $this->whenLoaded('empresa', fn () => [
                'id' => $this->empresa->id,
                'nome' => $this->empresa->nomeExibicao(),
                'cnpj' => $this->empresa->cnpj,
            ]),
            'eventos' => $this->whenLoaded('eventos', fn () => $this->eventos->map(fn ($e) => [
                'tipo' => $e->tipo->value,
                'rotulo' => $e->tipo->rotulo(),
                'statusNovo' => $e->status_novo?->value,
                'detalhe' => array_intersect_key($e->detalhe ?? [], array_flip([
                    'codigo', 'codigos', 'resultado', 'motivo', 'substituta', 'destinatarios',
                ])),
                'por' => $e->autor?->name,
                'em' => $e->created_at->toIso8601String(),
            ])->values()),
        ];
    }
}
