<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

use InvalidArgumentException;

/**
 * Grupo `obra` da DPS: obrigatório nos serviços de construção (subitens 07.02,
 * 07.04 a 07.08, 07.17, 07.19 e 14.14.03/04; E0370). A obra é identificada pelo
 * CNO (cadastro nacional de obras) ou, sem ele, pelo endereço.
 */
final readonly class ObraDps
{
    public function __construct(
        public ?string $cno = null,
        public ?EnderecoDps $endereco = null,
        public ?string $inscricaoImobiliaria = null,
    ) {
        if (blank($cno) && $endereco === null) {
            throw new InvalidArgumentException('Obra sem CNO nem endereço.');
        }
    }
}
