<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

/** Endereço nacional no formato da DPS (CEP e município precisam bater: E0138/E0653). */
final readonly class EnderecoDps
{
    public function __construct(
        public string $municipioIbge,
        public string $cep,
        public string $logradouro,
        public string $numero,
        public string $bairro,
        public ?string $complemento = null,
    ) {}
}
