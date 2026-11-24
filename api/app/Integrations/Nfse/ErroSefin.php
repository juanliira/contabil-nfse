<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

/** Um motivo de rejeição devolvido pela Sefin (ex.: E0166). */
final readonly class ErroSefin
{
    public function __construct(
        public string $codigo,
        public string $descricao,
        public ?string $complemento = null,
    ) {}
}
