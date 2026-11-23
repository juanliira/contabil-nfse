<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Valores em reais como string decimal ("15000.00"). Nunca float: 0.1 + 0.2
 * vira 0.30000000000000004, e contrato não aceita centavo errado.
 */
final class Dinheiro
{
    /** Aceita "15000", "15000.5", 15000 e devolve "15000.00". */
    public static function normalizar(mixed $valor): string
    {
        $texto = trim((string) $valor);

        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $texto)) {
            throw new \InvalidArgumentException("Valor monetário inválido: {$texto}");
        }

        [$inteiro, $centavos] = array_pad(explode('.', $texto), 2, '');

        return ltrim($inteiro, '0') === '' ? '0.'.str_pad($centavos, 2, '0') : ltrim($inteiro, '0').'.'.str_pad($centavos, 2, '0');
    }

    /** "15000.50" → 1500050. Contas de dinheiro em centavos inteiros. */
    public static function paraCentavos(string $decimal): int
    {
        [$inteiro, $centavos] = array_pad(explode('.', self::normalizar($decimal)), 2, '00');

        return (int) $inteiro * 100 + (int) $centavos;
    }

    /** 1500050 → "15000.50" (aceita negativo, para diferenças). */
    public static function deCentavos(int $centavos): string
    {
        $sinal = $centavos < 0 ? '-' : '';
        $absoluto = abs($centavos);

        return $sinal.intdiv($absoluto, 100).'.'.str_pad((string) ($absoluto % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Divide um valor em N partes que somam exatamente o total; a sobra de
     * centavos vai para a primeira ("10000.00" em 3 → 3333.34, 3333.33, 3333.33).
     *
     * @return list<string>
     */
    public static function dividir(string $total, int $partes): array
    {
        $centavos = self::paraCentavos($total);
        $base = intdiv($centavos, $partes);
        $sobra = $centavos - $base * $partes;

        return array_map(
            fn (int $i) => self::deCentavos($base + ($i === 0 ? $sobra : 0)),
            range(0, $partes - 1),
        );
    }
}
