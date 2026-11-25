<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

/**
 * Grupo `subst` da DPS (RN7): a nova nota substitui a de `chave`. Autorizada a
 * nova, a Sefin cancela a anterior por substituição.
 */
final readonly class SubstituicaoDps
{
    /** Códigos do leiaute (TSCodJustSubst). */
    public const array MOTIVOS = [
        '01' => 'Desenquadramento do Simples Nacional',
        '02' => 'Enquadramento no Simples Nacional',
        '03' => 'Inclusão retroativa de imunidade ou isenção',
        '04' => 'Exclusão retroativa de imunidade ou isenção',
        '05' => 'Rejeição pelo tomador ou intermediário',
        '99' => 'Outros',
    ];

    public function __construct(
        public string $chaveSubstituida,
        public string $codigoMotivo,
        /** De 15 a 255 caracteres (TSMotivo). */
        public string $motivo,
    ) {}
}
