<?php

declare(strict_types=1);

namespace App\Support\Fiscal;

/**
 * Código de barras ou linha digitável de guia (§7.5): só dígitos, 44, 47 ou 48
 * posições. Na linha de arrecadação (48, começa com 8, como o DAS) confere os
 * quatro dígitos verificadores de bloco pela regra da Febraban: terceiro dígito
 * 6 ou 7 = módulo 10; 8 ou 9 = módulo 11 (resto 0 ou 1 dá DV 0).
 */
final class CodigoBarrasGuia
{
    public static function normalizar(?string $codigo): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $codigo);

        return $digitos === '' ? null : $digitos;
    }

    public static function formatoValido(string $digitos): bool
    {
        return in_array(strlen($digitos), [44, 47, 48], true) && ctype_digit($digitos);
    }

    /** null = não há DV de bloco para conferir neste formato. */
    public static function digitosDeBlocoConferem(string $digitos): ?bool
    {
        if (strlen($digitos) !== 48 || $digitos[0] !== '8') {
            return null;
        }

        $modulo = match ($digitos[2]) {
            '6', '7' => 10,
            '8', '9' => 11,
            default => null,
        };
        if ($modulo === null) {
            return false;
        }

        foreach (str_split($digitos, 12) as $bloco) {
            $campo = substr($bloco, 0, 11);
            $dv = (int) $bloco[11];
            if (($modulo === 10 ? self::modulo10($campo) : self::modulo11($campo)) !== $dv) {
                return false;
            }
        }

        return true;
    }

    public static function modulo10(string $campo): int
    {
        $soma = 0;
        $peso = 2;
        for ($i = strlen($campo) - 1; $i >= 0; $i--) {
            $produto = (int) $campo[$i] * $peso;
            $soma += intdiv($produto, 10) + $produto % 10;
            $peso = $peso === 2 ? 1 : 2;
        }

        return (10 - $soma % 10) % 10;
    }

    public static function modulo11(string $campo): int
    {
        $soma = 0;
        $peso = 2;
        for ($i = strlen($campo) - 1; $i >= 0; $i--) {
            $soma += (int) $campo[$i] * $peso;
            $peso = $peso === 9 ? 2 : $peso + 1;
        }
        $resto = $soma % 11;

        return $resto <= 1 ? 0 : 11 - $resto;
    }
}
