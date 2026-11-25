<?php

declare(strict_types=1);

namespace App\Services\Nfse\Evento;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Services\Nfse\Dps\MontadorDps;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMElement;

/**
 * Pedido de registro de evento (pedRegEvento v1.01, Anexo II). Hoje só o
 * cancelamento (e101101). Id: "PRE" + chave de acesso (50) + tipo do evento (6).
 */
final class MontadorPedidoEvento
{
    public const string TIPO_CANCELAMENTO = '101101';

    /** Códigos do leiaute (TSCodJustCanc). */
    public const array MOTIVOS_CANCELAMENTO = [
        '1' => 'Erro na emissão',
        '2' => 'Serviço não prestado',
        '9' => 'Outros',
    ];

    /** @return array{id: string, xml: string} XML ainda sem assinatura */
    public function cancelamento(AmbienteEmissaoEnum $ambiente, string $chave, string $cnpjAutor, string $codigoMotivo, string $motivo, CarbonImmutable $quando): array
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $id = 'PRE'.$chave.self::TIPO_CANCELAMENTO;
        $filho = function (DOMElement $pai, string $nome, ?string $texto = null) use ($doc): DOMElement {
            $el = $doc->createElementNS(MontadorDps::NAMESPACE, $nome);
            if ($texto !== null) {
                $el->appendChild($doc->createTextNode($texto));
            }
            $pai->appendChild($el);

            return $el;
        };

        $raiz = $doc->createElementNS(MontadorDps::NAMESPACE, 'pedRegEvento');
        $raiz->setAttribute('versao', (string) config('nfse.versao_leiaute'));
        $doc->appendChild($raiz);

        $inf = $filho($raiz, 'infPedReg');
        $inf->setAttribute('Id', $id);
        $filho($inf, 'tpAmb', (string) config("nfse.ambientes.{$ambiente->value}.tp_amb"));
        $filho($inf, 'verAplic', (string) config('nfse.versao_aplicativo'));
        $filho($inf, 'dhEvento', $quando->format('Y-m-d\TH:i:sP'));
        $filho($inf, 'CNPJAutor', $cnpjAutor);
        $filho($inf, 'chNFSe', $chave);
        $evento = $filho($inf, 'e'.self::TIPO_CANCELAMENTO);
        $filho($evento, 'xDesc', 'Cancelamento de NFS-e');
        $filho($evento, 'cMotivo', $codigoMotivo);
        $filho($evento, 'xMotivo', $motivo);

        return ['id' => $id, 'xml' => (string) $doc->saveXML()];
    }
}
