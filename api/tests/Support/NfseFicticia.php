<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Integrations\Assinatura\XmlSecAssinador;
use App\Services\Certificado\CredencialCertificado;
use App\Services\Nfse\Dps\MontadorDps;
use DOMDocument;

/**
 * NFS-e fictícia no leiaute v1.01 (como a Sefin devolve): infNFSe com a DPS
 * dentro e a assinatura. Dados inventados, nenhum de contribuinte real.
 */
final class NfseFicticia
{
    public const string CHAVE = '35503082211222333000181000000000004226110000000019';

    public static function xml(string $xmlDps, CredencialCertificado $credencial, string $chave = self::CHAVE, string $numero = '42'): string
    {
        $dps = new DOMDocument;
        $dps->loadXML($xmlDps);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $ns = MontadorDps::NAMESPACE;
        $raiz = $doc->appendChild($doc->createElementNS($ns, 'NFSe'));
        $raiz->setAttribute('versao', '1.01');
        $inf = $raiz->appendChild($doc->createElementNS($ns, 'infNFSe'));
        $inf->setAttribute('Id', 'NFS'.$chave);

        $filho = function ($pai, string $nome, ?string $texto = null) use ($doc, $ns) {
            $el = $pai->appendChild($doc->createElementNS($ns, $nome));
            if ($texto !== null) {
                $el->appendChild($doc->createTextNode($texto));
            }

            return $el;
        };

        $filho($inf, 'xLocEmi', 'São Paulo');
        $filho($inf, 'xLocPrestacao', 'São Paulo');
        $filho($inf, 'nNFSe', $numero);
        $filho($inf, 'cLocIncid', '3550308');
        $filho($inf, 'xLocIncid', 'São Paulo');
        $filho($inf, 'xTribNac', 'Elaboração de programas de computadores, inclusive de jogos eletrônicos, independentemente da arquitetura construtiva da máquina em que o programa será executado.');
        $filho($inf, 'verAplic', 'SefinNac_Pre_1.0');
        $filho($inf, 'ambGer', '2');
        $filho($inf, 'tpEmis', '1');
        $filho($inf, 'procEmi', '1');
        $filho($inf, 'cStat', '100');
        $filho($inf, 'dhProc', '2026-11-24T10:00:05-03:00');
        $filho($inf, 'nDFSe', '123456');

        $emit = $filho($inf, 'emit');
        $filho($emit, 'CNPJ', '11222333000181');
        $filho($emit, 'IM', '1234567');
        $filho($emit, 'xNome', 'DEMO DESENVOLVIMENTO DE SISTEMAS LTDA');
        $end = $filho($emit, 'enderNac');
        $filho($end, 'xLgr', 'RUA EXEMPLO');
        $filho($end, 'nro', '100');
        $filho($end, 'xBairro', 'CENTRO');
        $filho($end, 'cMun', '3550308');
        $filho($end, 'UF', 'SP');
        $filho($end, 'CEP', '01001000');

        $valores = $filho($inf, 'valores');
        $filho($valores, 'vLiq', '1500.00');

        $inf->appendChild($doc->importNode($dps->documentElement, true));

        return (new XmlSecAssinador)->assinar((string) $doc->saveXML(), 'infNFSe', $credencial);
    }
}
