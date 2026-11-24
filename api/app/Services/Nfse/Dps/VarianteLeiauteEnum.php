<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

/**
 * Variantes do leiaute 1.01 em uso (24/11/2026). A ordem dos elementos é exigida
 * pelo XSD, então o mesmo XML não vale nos dois ambientes.
 */
enum VarianteLeiauteEnum: string
{
    /** Produção (esquema 1.01 de 09/02/2026). */
    case V101 = 'v1.01';
    /** Produção restrita (esquema 1.01 de 20/10/2026, com a Reforma Tributária). */
    case V101_RTC = 'v1.01-rtc';

    /** O grupo da Reforma Tributária pede a finalidade da nota (finNFSe). */
    public function informaFinalidade(): bool
    {
        return $this === self::V101_RTC;
    }

    /** No leiaute com a Reforma, o código NBS vem antes da descrição do serviço. */
    public function nbsAntesDaDescricao(): bool
    {
        return $this === self::V101_RTC;
    }
}
