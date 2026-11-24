<?php

declare(strict_types=1);

namespace App\Integrations\Assinatura;

use App\Services\Certificado\CredencialCertificado;

/** Assina um documento fiscal (XMLDSig enveloped) com o A1 da empresa. */
interface AssinadorXmlInterface
{
    /**
     * Assina o elemento `$elemento` (pelo atributo Id) e põe a assinatura como
     * último filho da raiz, sem prefixo de namespace (E1228 da Sefin).
     */
    public function assinar(string $xml, string $elemento, CredencialCertificado $credencial): string;
}
