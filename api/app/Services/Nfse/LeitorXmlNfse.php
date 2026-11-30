<?php

declare(strict_types=1);

namespace App\Services\Nfse;

use App\Services\Nfse\Dps\MontadorDps;
use DOMDocument;
use DOMElement;
use DOMXPath;

/** Lê do XML da NFS-e autorizada o que a nota guarda em coluna (número e valor líquido). */
final class LeitorXmlNfse
{
    public const string EVENTO_SUBSTITUICAO = '105102';

    public function hashDps(string $xml): ?string
    {
        $x = $this->xpath($xml);
        $dps = $x?->query('/n:DPS/n:infDPS | /n:NFSe/n:infNFSe/n:DPS/n:infDPS')->item(0);
        if (!$dps instanceof DOMElement) {
            return null;
        }

        // Estes campos podem mudar ao assinar de novo a mesma operação.
        foreach ($x->query('n:dhEmi | n:verAplic', $dps) as $campo) {
            $dps->removeChild($campo);
        }
        $canonico = $dps->C14N(true);

        return is_string($canonico) && $canonico !== '' ? hash('sha256', $canonico) : null;
    }

    public function pertenceADps(?string $xml, string $chave, ?string ...$hashes): bool
    {
        if ($xml === null || $this->xpath($xml)?->evaluate('string(/n:NFSe/n:infNFSe/@Id)') !== 'NFS'.$chave) {
            return false;
        }

        $hash = $this->hashDps($xml);

        return $hash !== null && in_array($hash, $hashes, true);
    }

    /** @return array{numero: ?string, valorLiquido: ?string} */
    public function ler(string $xml): array
    {
        $x = $this->xpath($xml);
        if ($x === null) {
            return ['numero' => null, 'valorLiquido' => null];
        }

        $texto = fn (string $caminho): ?string => ($v = trim($x->evaluate("string({$caminho})"))) !== '' ? $v : null;

        return [
            'numero' => $texto('//n:infNFSe/n:nNFSe'),
            'valorLiquido' => $texto('//n:infNFSe/n:valores/n:vLiq'),
        ];
    }

    /** @return ?array{codigo: string, motivo: string, processadoEm: string} */
    public function eventoCancelamento(string $xml, string $chave): ?array
    {
        $x = $this->xpath($xml);
        $base = '/n:evento/n:infEvento';
        if ($x === null || $x->evaluate("string({$base}/@Id)") !== 'EVT'.$chave.'101101001') {
            return null;
        }
        $pedido = "{$base}/n:pedRegEvento/n:infPedReg";
        if ($x->evaluate("string({$pedido}/n:chNFSe)") !== $chave) {
            return null;
        }
        $codigo = $x->evaluate("string({$pedido}/n:e101101/n:cMotivo)");
        $motivo = $x->evaluate("string({$pedido}/n:e101101/n:xMotivo)");
        $processadoEm = $x->evaluate("string({$base}/n:dhProc)");

        return $codigo !== '' && $motivo !== '' && $processadoEm !== ''
            ? ['codigo' => $codigo, 'motivo' => $motivo, 'processadoEm' => $processadoEm]
            : null;
    }

    public function chaveSubstitutaDoEvento(?string $xml, string $chave): ?string
    {
        $x = $xml === null ? null : $this->xpath($xml);
        $base = '/n:evento/n:infEvento';
        if ($x === null || $x->evaluate("string({$base}/@Id)") !== 'EVT'.$chave.self::EVENTO_SUBSTITUICAO.'001') {
            return null;
        }
        $pedido = "{$base}/n:pedRegEvento/n:infPedReg";
        $substituta = $x->evaluate("string({$pedido}/n:e105102/n:chSubstituta)");

        return $x->evaluate("string({$pedido}/n:chNFSe)") === $chave && preg_match('/^\d{50}$/D', $substituta) === 1
            ? $substituta : null;
    }

    private function xpath(string $xml): ?DOMXPath
    {
        $doc = new DOMDocument;
        $anterior = libxml_use_internal_errors(true);
        try {
            if ($xml === '' || !$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS) || $doc->doctype !== null) {
                return null;
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);
        }

        $x = new DOMXPath($doc);
        $x->registerNamespace('n', MontadorDps::NAMESPACE);

        return $x;
    }
}
