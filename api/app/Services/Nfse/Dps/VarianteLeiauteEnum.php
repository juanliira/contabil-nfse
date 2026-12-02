<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

/**
 * Variantes do leiaute 1.01 (01/12/2026). A ordem dos elementos é exigida pelo XSD,
 * então o mesmo XML não vale nos dois ambientes.
 */
enum VarianteLeiauteEnum: string
{
    /** Produção (esquema 1.01 de 09/02/2026). */
    case V101 = 'v1.01';
    /** Esquema 1.01 de 20/10/2026, com a Reforma Tributária (NT 009). Fica para a produção, quando ela migrar. */
    case V101_RTC = 'v1.01-rtc';
    /** Produção restrita desde 25/11/2026 (esquema de 24/11/2026): indDest obrigatório no infDPS. */
    case V101_RTC_20261124 = 'v1.01-rtc-20261124';

    /** O grupo da Reforma Tributária pede a finalidade da nota (finNFSe). */
    public function informaFinalidade(): bool
    {
        return $this !== self::V101;
    }

    /** No leiaute com a Reforma, o código NBS vem antes da descrição do serviço. */
    public function nbsAntesDaDescricao(): bool
    {
        return $this !== self::V101;
    }

    /** Indicador do destinatário (indDest) logo depois do tomador, obrigatório mesmo sem tomador. */
    public function informaDestinatario(): bool
    {
        return $this === self::V101_RTC_20261124;
    }
}
