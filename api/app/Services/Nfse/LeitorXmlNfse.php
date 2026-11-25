<?php

declare(strict_types=1);

namespace App\Services\Nfse;

use App\Services\Nfse\Dps\MontadorDps;
use DOMDocument;
use DOMXPath;

/** Lê do XML da NFS-e autorizada o que a nota guarda em coluna (número e valor líquido). */
final class LeitorXmlNfse
{
    /** @return array{numero: ?string, valorLiquido: ?string} */
    public function ler(string $xml): array
    {
        $doc = new DOMDocument;
        $anterior = libxml_use_internal_errors(true);
        $carregou = $doc->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        if (!$carregou) {
            return ['numero' => null, 'valorLiquido' => null];
        }

        $x = new DOMXPath($doc);
        $x->registerNamespace('n', MontadorDps::NAMESPACE);
        $texto = fn (string $caminho): ?string => ($v = trim($x->evaluate("string({$caminho})"))) !== '' ? $v : null;

        return [
            'numero' => $texto('//n:infNFSe/n:nNFSe'),
            'valorLiquido' => $texto('//n:infNFSe/n:valores/n:vLiq'),
        ];
    }
}
