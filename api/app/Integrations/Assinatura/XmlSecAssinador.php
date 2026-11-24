<?php

declare(strict_types=1);

namespace App\Integrations\Assinatura;

use App\Services\Certificado\CredencialCertificado;
use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use RobRichards\XMLSecLibs\XMLSecurityKey;

/**
 * XMLDSig com a xmlseclibs: C14N, enveloped, referência ao Id do elemento.
 * O algoritmo (sha1 ou sha256) vem do config porque a Receita ainda não
 * publicou qual exige para a DPS (ESPECIFICACAO A14).
 */
final readonly class XmlSecAssinador implements AssinadorXmlInterface
{
    private const array ALGORITMOS = [
        'sha1' => [XMLSecurityDSig::SHA1, XMLSecurityKey::RSA_SHA1],
        'sha256' => [XMLSecurityDSig::SHA256, XMLSecurityKey::RSA_SHA256],
    ];

    public function __construct(private string $algoritmo = 'sha256')
    {
        if (!isset(self::ALGORITMOS[$algoritmo])) {
            throw new InvalidArgumentException("Algoritmo de assinatura não suportado: {$algoritmo}");
        }
    }

    public function assinar(string $xml, string $elemento, CredencialCertificado $credencial): string
    {
        [$resumo, $assinatura] = self::ALGORITMOS[$this->algoritmo];

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->preserveWhiteSpace = false;
        $doc->loadXML($xml, LIBXML_NONET);

        $alvo = $doc->getElementsByTagName($elemento)->item(0);
        if (!$alvo instanceof DOMElement || !$alvo->hasAttribute('Id')) {
            throw new InvalidArgumentException("Elemento {$elemento} com Id não encontrado no XML.");
        }

        // Prefixo vazio: a Sefin recusa "ds:" na assinatura (E1228).
        $dsig = new XMLSecurityDSig('');
        $dsig->setCanonicalMethod(XMLSecurityDSig::C14N);
        $dsig->addReference(
            $alvo,
            $resumo,
            ['http://www.w3.org/2000/09/xmldsig#enveloped-signature', XMLSecurityDSig::C14N],
            ['id_name' => 'Id', 'overwrite' => false],
        );

        $chave = new XMLSecurityKey($assinatura, ['type' => 'private']);
        $chave->loadKey($credencial->chavePrivadaPem());
        $dsig->sign($chave);
        $dsig->add509Cert($credencial->certificadoPem, true);
        $dsig->appendSignature($doc->documentElement);

        return (string) $doc->saveXML();
    }
}
