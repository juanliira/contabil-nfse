<?php

declare(strict_types=1);

namespace App\Services\Fiscal;

/**
 * Conta de dinheiro e percentual em string decimal (bcmath), nunca float.
 * Arredondamento comercial (meio para cima), como no DAS.
 */
final class Decimal
{
    private const int ESCALA = 10;

    public static function soma(string ...$valores): string
    {
        return array_reduce($valores, fn (string $total, string $v): string => bcadd($total, $v, self::ESCALA), '0');
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, self::ESCALA);
    }

    public static function mul(string $a, string $b): string
    {
        return bcmul($a, $b, self::ESCALA);
    }

    public static function div(string $a, string $b): string
    {
        return bcdiv($a, $b, self::ESCALA);
    }

    /** Percentual de um valor: valor × pct / 100. */
    public static function percentual(string $valor, string $pct): string
    {
        return self::div(self::mul($valor, $pct), '100');
    }

    public static function compara(string $a, string $b): int
    {
        return bccomp($a, $b, self::ESCALA);
    }

    public static function arredondar(string $valor, int $casas = 2): string
    {
        $meio = '0.'.str_repeat('0', $casas).'5';
        $ajustado = bccomp($valor, '0', self::ESCALA) >= 0 ? bcadd($valor, $meio, self::ESCALA) : bcsub($valor, $meio, self::ESCALA);

        return bcadd($ajustado, '0', $casas);
    }
}
