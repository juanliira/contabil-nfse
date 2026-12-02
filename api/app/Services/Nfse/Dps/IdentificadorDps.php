<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

use InvalidArgumentException;

/**
 * Id da DPS (TSIdDPS, 45 caracteres): "DPS" + município emissor (7) + tipo de
 * inscrição (1 CPF, 2 CNPJ) + inscrição (14) + série (5) + número (15), com
 * zeros à esquerda. Sem o prefixo "DPS", é o {id} das consultas `GET /dps/{id}` (RN4).
 */
final class IdentificadorDps
{
    public static function de(string $municipioEmissor, string $cnpj, string $serie, int $numero): string
    {
        if (preg_match('/^\d{7}$/', $municipioEmissor) !== 1 || preg_match('/^[0-9A-Z]{14}$/', $cnpj) !== 1) {
            throw new InvalidArgumentException('Município ou CNPJ fora do formato da DPS.');
        }

        if (preg_match('/^\d{1,5}$/', $serie) !== 1 || $numero < 1 || $numero > 999_999_999_999_999) {
            throw new InvalidArgumentException('Série ou número da DPS fora do formato.');
        }

        return 'DPS'.$municipioEmissor.'2'.$cnpj.str_pad($serie, 5, '0', STR_PAD_LEFT).str_pad((string) $numero, 15, '0', STR_PAD_LEFT);
    }
}
