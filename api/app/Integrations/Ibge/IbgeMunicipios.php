<?php

declare(strict_types=1);

namespace App\Integrations\Ibge;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * API de localidades do IBGE (oficial e gratuita). A lista de cada UF muda
 * raramente: fica em cache por 30 dias, uma chamada por estado.
 */
final readonly class IbgeMunicipios implements MunicipiosIbgeInterface
{
    public function codigoPorNome(string $uf, string $municipio): ?string
    {
        $uf = strtoupper(trim($uf));

        if (preg_match('/^[A-Z]{2}$/', $uf) !== 1) {
            return null;
        }

        return $this->municipiosDa($uf)[self::normalizar($municipio)] ?? null;
    }

    /** @return array<string, string> nome normalizado => código IBGE */
    private function municipiosDa(string $uf): array
    {
        $chave = "ibge:municipios:{$uf}";
        $guardado = Cache::get($chave);

        if (is_array($guardado)) {
            return $guardado;
        }

        try {
            $resposta = Http::acceptJson()->timeout(8)
                ->get((string) config('services.ibge.url')."/api/v1/localidades/estados/{$uf}/municipios", ['view' => 'nivelado']);
        } catch (ConnectionException) {
            Log::info('[IbgeMunicipios] Sem conexão com o IBGE.');

            return [];
        }

        if (!$resposta->successful()) {
            Log::info('[IbgeMunicipios] IBGE respondeu erro.', ['status' => $resposta->status()]);

            return [];
        }

        $mapa = [];
        foreach ((array) $resposta->json() as $m) {
            if (isset($m['municipio-id'], $m['municipio-nome'])) {
                $mapa[self::normalizar((string) $m['municipio-nome'])] = (string) $m['municipio-id'];
            }
        }

        if ($mapa !== []) {
            Cache::put($chave, $mapa, now()->addDays(30));
        }

        return $mapa;
    }

    /** "São João d'Aliança" e "SAO JOAO D ALIANCA" viram a mesma chave. */
    private static function normalizar(string $nome): string
    {
        return (string) Str::of(Str::ascii($nome))->upper()->replaceMatches('/[^A-Z0-9]+/', ' ')->squish();
    }
}
