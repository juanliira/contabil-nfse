<?php

declare(strict_types=1);

namespace App\Enums\Guia;

/** Derivada, nunca gravada (§7.5): paga, atrasada ou a vencer. */
enum SituacaoGuiaEnum: string
{
    case A_VENCER = 'a_vencer';
    case ATRASADA = 'atrasada';
    case PAGA = 'paga';

    public function rotulo(): string
    {
        return match ($this) {
            self::A_VENCER => 'A vencer',
            self::ATRASADA => 'Atrasada',
            self::PAGA => 'Paga',
        };
    }
}
