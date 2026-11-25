<?php

declare(strict_types=1);

namespace App\Services\Nfse\Dps;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Exceptions\Nfse\DpsInvalidaException;
use DOMDocument;
use RuntimeException;

/**
 * Valida a DPS contra o XSD oficial guardado no repositório (sem rede:
 * LIBXML_NONET). Roda antes de assinar e antes de enviar.
 */
final readonly class ValidadorXsd
{
    public function __construct(private string $pastaXsd) {}

    public static function paraAmbiente(AmbienteEmissaoEnum $ambiente): self
    {
        return new self((string) config("nfse.ambientes.{$ambiente->value}.xsd"));
    }

    /**
     * @throws DpsInvalidaException
     */
    public function validarDps(string $xml): void
    {
        $this->validar($xml, 'DPS_v1.01.xsd');
    }

    /**
     * @throws DpsInvalidaException
     */
    public function validarPedidoEvento(string $xml): void
    {
        $this->validar($xml, 'pedRegEvento_v1.01.xsd');
    }

    /**
     * A mensagem do libxml repete o valor recusado (pode ser CPF, nome, valor):
     * a mensagem vai para o log, então o valor sai e fica só o campo e a regra.
     */
    private function semValores(string $mensagem): string
    {
        return (string) preg_replace(
            ["/The value '[^']*'/", "/'[^']*' is not a valid value/", "/\[facet '([a-zA-Z]+)'\] /"],
            ['The value [omitido]', '[omitido] is not a valid value', '[$1] '],
            $mensagem,
        );
    }

    private function validar(string $xml, string $arquivo): void
    {
        $esquema = $this->pastaXsd.'/'.$arquivo;
        if (!is_file($esquema)) {
            throw new RuntimeException("Esquema XSD não encontrado: {$esquema}");
        }

        $anterior = libxml_use_internal_errors(true);
        libxml_clear_errors();

        try {
            $doc = new DOMDocument;
            $carregou = $doc->loadXML($xml, LIBXML_NONET);
            $valido = $carregou && $doc->schemaValidate($esquema, LIBXML_NONET);
            $erros = array_map(
                fn (\LibXMLError $e): string => $this->semValores(trim($e->message)).' (linha '.$e->line.')',
                libxml_get_errors(),
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);
        }

        if (!$valido) {
            throw new DpsInvalidaException($erros !== [] ? $erros : ['XML mal formado.']);
        }
    }
}
