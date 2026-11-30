<?php

declare(strict_types=1);

namespace App\Support\Auditoria;

use App\Models\AgendamentoNota;
use App\Models\Atividade;
use App\Models\Certificado;
use App\Models\Conta;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\Guia;
use App\Models\NotaFiscal;
use App\Models\User;

final class CamposAuditoria
{
    /** Somente os campos necessários para identificar a alteração auditada. */
    public static function filtrar(string $classe, array $valores): array
    {
        $campos = match ($classe) {
            Conta::class => ['nome', 'cnpj', 'status', 'demo'],
            User::class => ['name', 'tipo', 'status', 'papel'],
            Empresa::class => ['razao_social', 'nome_fantasia', 'ambiente_emissao', 'anexo_simples', 'ativa'],
            Atividade::class => ['codigo_tributacao_nacional', 'item_lista_servico', 'cnae', 'nbs', 'padrao'],
            Certificado::class => ['valido_de', 'valido_ate', 'ativo', 'substituido_em'],
            Guia::class => ['tipo', 'competencia', 'vencimento', 'paga_em', 'paga_por'],
            Documento::class => ['categoria', 'competencia'],
            NotaFiscal::class => ['status'],
            AgendamentoNota::class => ['ambiente', 'dia_do_mes', 'inicio', 'fim', 'pausado_em'],
            default => [],
        };

        return array_intersect_key($valores, array_fill_keys($campos, true));
    }
}
