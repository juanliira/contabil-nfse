<?php

declare(strict_types=1);

namespace App\Integrations\Cnpj;

use App\Exceptions\Empresa\ConsultaCnpjIndisponivelException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * ReceitaWS (gratuita, 3 consultas por minuto). Reserva da BrasilAPI: costuma ter
 * empresas abertas há pouco. Não traz o código IBGE (a cadeia completa pelo IBGE).
 */
final readonly class ReceitaWsConsultaCnpj implements ConsultaCnpjInterface
{
    public function consultar(string $cnpj): ?DadosCnpj
    {
        try {
            $resposta = Http::baseUrl((string) config('services.consulta_cnpj.url_receitaws'))
                ->acceptJson()
                ->timeout(10)
                ->get("/v1/cnpj/{$cnpj}");
        } catch (ConnectionException) {
            throw new ConsultaCnpjIndisponivelException;
        }

        // 429: passou do limite gratuito; outro erro HTTP: fora do ar.
        if (!$resposta->successful()) {
            throw new ConsultaCnpjIndisponivelException;
        }

        $d = $resposta->json();

        // A ReceitaWS responde 200 com status ERROR para CNPJ inexistente ou inválido.
        if (($d['status'] ?? null) !== 'OK' || empty($d['nome'])) {
            return null;
        }

        $cnaes = [];
        foreach ([...($d['atividade_principal'] ?? []), ...($d['atividades_secundarias'] ?? [])] as $atividade) {
            $codigo = self::digitos((string) ($atividade['code'] ?? ''));
            // "00.00-0-00" é como a ReceitaWS diz "sem atividade secundária".
            if (strlen($codigo) === 7 && $codigo !== '0000000') {
                $cnaes[] = ['codigo' => $codigo, 'descricao' => (string) ($atividade['text'] ?? '')];
            }
        }

        return new DadosCnpj(
            cnpj: $cnpj,
            razaoSocial: (string) $d['nome'],
            nomeFantasia: ($d['fantasia'] ?? '') !== '' ? (string) $d['fantasia'] : null,
            municipioIbge: null,
            municipioNome: $d['municipio'] ?? null,
            uf: $d['uf'] ?? null,
            endereco: [
                'logradouro' => ($d['logradouro'] ?? '') !== '' ? $d['logradouro'] : null,
                'numero' => ($d['numero'] ?? '') !== '' ? $d['numero'] : null,
                'complemento' => ($d['complemento'] ?? '') !== '' ? $d['complemento'] : null,
                'bairro' => ($d['bairro'] ?? '') !== '' ? $d['bairro'] : null,
                'cep' => isset($d['cep']) ? self::digitos((string) $d['cep']) : null,
            ],
            cnaes: $cnaes,
            situacao: $d['situacao'] ?? null,
        );
    }

    private static function digitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor) ?? '';
    }
}
