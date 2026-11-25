<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

use App\Services\Nfse\Dps\MontadorDps;
use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * NFS-e no leiaute v1.01, como a Sefin devolve, montada em volta da DPS que o
 * emissor falso recebeu: serve ao ambiente local e aos testes (o PDF oficial
 * funciona sem rede). Sem assinatura da Sefin e marcada como simulada.
 */
final class NfseFicticia
{
    public static function deDps(string $xmlDps, string $chave, string $numero): string
    {
        $dps = new DOMDocument;
        $dps->loadXML($xmlDps, LIBXML_NONET);
        $x = new DOMXPath($dps);
        $x->registerNamespace('n', MontadorDps::NAMESPACE);
        $valor = fn (string $caminho): string => trim($x->evaluate("string({$caminho})"));

        $doc = new DOMDocument('1.0', 'UTF-8');
        $ns = MontadorDps::NAMESPACE;
        $filho = function (DOMElement|DOMDocument $pai, string $nome, ?string $texto = null) use ($doc, $ns): DOMElement {
            $el = $doc->createElementNS($ns, $nome);
            if ($texto !== null && $texto !== '') {
                $el->appendChild($doc->createTextNode($texto));
            }
            $pai->appendChild($el);

            return $el;
        };

        $raiz = $filho($doc, 'NFSe');
        $raiz->setAttribute('versao', '1.01');
        $inf = $filho($raiz, 'infNFSe');
        $inf->setAttribute('Id', 'NFS'.$chave);
        $municipio = $valor('//n:infDPS/n:cLocEmi');

        $filho($inf, 'xLocEmi', "Município {$municipio}");
        $filho($inf, 'xLocPrestacao', 'Município '.$valor('//n:serv/n:locPrest/n:cLocPrestacao'));
        $filho($inf, 'nNFSe', $numero);
        $filho($inf, 'xTribNac', 'Serviço '.$valor('//n:serv/n:cServ/n:cTribNac').' (emissor simulado)');
        $filho($inf, 'verAplic', 'EmissorFalso');
        $filho($inf, 'ambGer', '2');
        $filho($inf, 'tpEmis', '1');
        $filho($inf, 'cStat', '100');
        $filho($inf, 'dhProc', now(config('app.timezone'))->format('Y-m-d\TH:i:sP'));
        $filho($inf, 'nDFSe', $numero);

        $emit = $filho($inf, 'emit');
        $filho($emit, 'CNPJ', $valor('//n:prest/n:CNPJ'));
        if (($im = $valor('//n:prest/n:IM')) !== '') {
            $filho($emit, 'IM', $im);
        }
        $filho($emit, 'xNome', 'PRESTADOR (EMISSOR SIMULADO)');
        $end = $filho($emit, 'enderNac');
        $filho($end, 'xLgr', 'NÃO INFORMADO');
        $filho($end, 'nro', 'S/N');
        $filho($end, 'xBairro', 'NÃO INFORMADO');
        $filho($end, 'cMun', $municipio);
        $filho($end, 'UF', 'SP');
        $filho($end, 'CEP', '01001000');

        $valores = $filho($inf, 'valores');
        $filho($valores, 'vLiq', $valor('//n:valores/n:vServPrest/n:vServ'));
        $filho($inf, 'xOutInf', 'Nota simulada pelo emissor falso do sistema: sem valor fiscal.');

        $inf->appendChild($doc->importNode($dps->documentElement, true));

        return (string) $doc->saveXML();
    }
}
