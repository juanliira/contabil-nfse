<?php

declare(strict_types=1);

namespace App\Integrations\Cnpj;

use App\Exceptions\Empresa\ConsultaCnpjIndisponivelException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * BrasilAPI (gratuita, dados da Receita Federal). Só o CNPJ sai do sistema,
 * e CNPJ é dado público da empresa.
 */
final readonly class BrasilApiConsultaCnpj implements ConsultaCnpjInterface
{
    public function consultar(string $cnpj): ?DadosCnpj
    {
        try {
            $resposta = Http::baseUrl((string) config('services.consulta_cnpj.url'))
                ->acceptJson()
                ->timeout(8)
                ->retry(1, 300, throw: false)
                ->get("/api/cnpj/v1/{$cnpj}");
        } catch (ConnectionException) {
            throw new ConsultaCnpjIndisponivelException;
        }

        if ($resposta->notFound() || $resposta->status() === 400) {
            return null;
        }

        if (!$resposta->successful()) {
            throw new ConsultaCnpjIndisponivelException;
        }

        $d = $resposta->json();
        $cnaes = [];
        if (!empty($d['cnae_fiscal'])) {
            $cnaes[] = ['codigo' => self::digitos((string) $d['cnae_fiscal']), 'descricao' => (string) ($d['cnae_fiscal_descricao'] ?? '')];
        }
        foreach ($d['cnaes_secundarios'] ?? [] as $secundario) {
            if (!empty($secundario['codigo'])) {
                $cnaes[] = ['codigo' => self::digitos((string) $secundario['codigo']), 'descricao' => (string) ($secundario['descricao'] ?? '')];
            }
        }

        return new DadosCnpj(
            cnpj: $cnpj,
            razaoSocial: (string) ($d['razao_social'] ?? ''),
            nomeFantasia: ($d['nome_fantasia'] ?? '') !== '' ? (string) $d['nome_fantasia'] : null,
            municipioIbge: !empty($d['codigo_municipio_ibge']) ? str_pad((string) $d['codigo_municipio_ibge'], 7, '0', STR_PAD_LEFT) : null,
            municipioNome: $d['municipio'] ?? null,
            uf: $d['uf'] ?? null,
            endereco: [
                'logradouro' => trim(($d['descricao_tipo_de_logradouro'] ?? '').' '.($d['logradouro'] ?? '')) ?: null,
                'numero' => $d['numero'] ?? null,
                'complemento' => ($d['complemento'] ?? '') !== '' ? $d['complemento'] : null,
                'bairro' => $d['bairro'] ?? null,
                'cep' => isset($d['cep']) ? self::digitos((string) $d['cep']) : null,
            ],
            cnaes: $cnaes,
            situacao: $d['descricao_situacao_cadastral'] ?? null,
        );
    }

    private static function digitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor) ?? '';
    }
}
