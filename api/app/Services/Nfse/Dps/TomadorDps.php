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
        /** Sem máscara: CNPJ com 14 caracteres (pode ter letras, A13) ou CPF com 11 dígitos. */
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
