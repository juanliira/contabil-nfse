<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

/**
 * Tomador do serviço na DPS. CNPJ ou CPF exige nome (E0233); o endereço só é
 * obrigatório com ISS retido (E0237).
 */
final readonly class TomadorDps
{
    public function __construct(
        /** Só dígitos: 14 (CNPJ) ou 11 (CPF). */
        public string $documento,
        public string $nome,
        public ?string $email = null,
        public ?EnderecoDps $endereco = null,
    ) {}

    public function ehCnpj(): bool
    {
        return strlen($this->documento) === 14;
    }
}
