<?php

declare(strict_types=1);

namespace Tests\Unit\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Integrations\Assinatura\XmlSecAssinador;
use App\Services\Nfse\Dps\MontadorDps;
use App\Services\Nfse\Dps\ValidadorXsd;
use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RobRichards\XMLSecLibs\XMLSecEnc;
use RobRichards\XMLSecLibs\XMLSecurityDSig;
use Tests\Concerns\CriaDps;
use Tests\TestCase;

class XmlSecAssinadorTest extends TestCase
{
    use CriaDps;

    /** @return array<string, array{string, string}> */
    public static function algoritmos(): array
    {
        return [
            'sha256' => ['sha256', 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256'],
            'sha1' => ['sha1', 'http://www.w3.org/2000/09/xmldsig#rsa-sha1'],
        ];
    }

    #[Test]
    #[DataProvider('algoritmos')]
    public function assina_o_infdps_de_forma_verificavel_e_sem_prefixo(string $algoritmo, string $uriAssinatura): void
    {
        ['id' => $id, 'xml' => $xml] = MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($this->dadosDps());

        $assinado = (new XmlSecAssinador($algoritmo))->assinar($xml, 'infDPS', $this->credencialDeTeste());

        $this->assertStringNotContainsString('ds:', $assinado);
        $this->assertStringContainsString('<Signature xmlns="http://www.w3.org/2000/09/xmldsig#">', $assinado);
        $this->assertStringContainsString('<Reference URI="#'.$id.'">', $assinado);
        $this->assertStringContainsString($uriAssinatura, $assinado);
        // O Id original fica: a referência não pode criar outro atributo.
        $this->assertSame(1, substr_count($assinado, 'Id="'));
        $this->assertSame('Signature', $this->documento($assinado)->documentElement->lastChild?->localName);
        $this->assertTrue($this->assinaturaConfere($assinado));

        ValidadorXsd::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->validarDps($assinado);
    }

    #[Test]
    public function alterar_o_conteudo_depois_de_assinar_invalida_a_assinatura(): void
    {
        ['xml' => $xml] = MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($this->dadosDps());
        $assinado = (new XmlSecAssinador)->assinar($xml, 'infDPS', $this->credencialDeTeste());

        $adulterado = str_replace('<vServ>1500.00</vServ>', '<vServ>15.00</vServ>', $assinado);

        $this->assertFalse($this->assinaturaConfere($adulterado));
    }

    #[Test]
    public function credencial_nao_mostra_a_chave_privada(): void
    {
        $credencial = $this->credencialDeTeste();

        $this->assertStringNotContainsString('PRIVATE KEY', print_r($credencial, true));
        $this->assertStringNotContainsString('PRIVATE KEY', var_export((array) $credencial->__debugInfo(), true));
        $this->expectException(\LogicException::class);
        serialize($credencial);
    }

    #[Test]
    public function algoritmo_desconhecido_e_recusado(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new XmlSecAssinador('md5');
    }

    private function assinaturaConfere(string $xml): bool
    {
        $doc = $this->documento($xml);
        $dsig = new XMLSecurityDSig;
        $no = $dsig->locateSignature($doc);
        $this->assertNotNull($no);
        $dsig->canonicalizeSignedInfo();
        $dsig->idKeys = ['Id'];

        try {
            if (!$dsig->validateReference()) {
                return false;
            }
        } catch (\Exception) {
            return false;
        }

        $chave = $dsig->locateKey();
        XMLSecEnc::staticLocateKeyInfo($chave, $no);

        return $dsig->verify($chave) === 1;
    }

    private function documento(string $xml): DOMDocument
    {
        $doc = new DOMDocument;
        $doc->loadXML($xml);

        return $doc;
    }
}
