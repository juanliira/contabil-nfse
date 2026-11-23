<?php

declare(strict_types=1);

namespace App\Enums\Empresa;

/** No MVP só Simples Nacional ME/EPP; MEI fica para a fase 2 (ESPECIFICACAO §12). */
enum RegimeTributarioEnum: string
{
    case SIMPLES_ME_EPP = 'simples_me_epp';

    public function rotulo(): string
    {
        return match ($this) {
            self::SIMPLES_ME_EPP => 'Simples Nacional (ME/EPP)',
        };
    }
}
