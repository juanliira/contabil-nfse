<?php

declare(strict_types=1);

namespace App\Services\Certificado;

use Illuminate\Support\Carbon;

/** O que se guarda em claro do certificado: só metadados (ESPECIFICACAO §8). */
final readonly class DadosCertificado
{
    public function __construct(
        public ?string $cnpj,
        public string $titular,
        public ?string $emissor,
        public string $numeroSerie,
        public Carbon $validoDe,
        public Carbon $validoAte,
    ) {}
}
