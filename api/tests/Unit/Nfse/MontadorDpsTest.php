<?php

declare(strict_types=1);

namespace Tests\Unit\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Exceptions\Nfse\DpsInvalidaException;
use App\Services\Nfse\Dps\EnderecoDps;
use App\Services\Nfse\Dps\IdentificadorDps;
use App\Services\Nfse\Dps\MontadorDps;
use App\Services\Nfse\Dps\ObraDps;
use App\Services\Nfse\Dps\TomadorDps;
use App\Services\Nfse\Dps\ValidadorXsd;
use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaDps;
use Tests\TestCase;

class MontadorDpsTest extends TestCase
{
    use CriaDps;

    /** @return array<string, array{AmbienteEmissaoEnum}> */
    public static function ambientes(): array
    {
        return ['produção restrita' => [AmbienteEmissaoEnum::PRODUCAO_RESTRITA], 'produção' => [AmbienteEmissaoEnum::PRODUCAO]];
    }

    /** @return array<string, array{AmbienteEmissaoEnum, string}> */
    public static function ambientesECasos(): array
    {
        $casos = [];
        foreach (self::ambientes() as $nome => [$ambiente]) {
            foreach (['tomador_cnpj', 'tomador_cpf', 'sem_tomador', 'iss_retido', 'sem_nbs_e_im', 'obra_por_endereco', 'obra_por_cno'] as $caso) {
                $casos["{$nome}: {$caso}"] = [$ambiente, $caso];
            }
        }

        return $casos;
    }

    #[Test]
    #[DataProvider('ambientesECasos')]
    public function dps_passa_no_xsd_oficial_do_ambiente(AmbienteEmissaoEnum $ambiente, string $caso): void
    {
        $dados = $this->dadosDps(['ambiente' => $ambiente, ...match ($caso) {
            'tomador_cpf' => ['tomador' => new TomadorDps('52998224725', 'MARIA EXEMPLO')],
            'sem_tomador' => ['tomador' => null],
            'iss_retido' => ['issRetido' => true],
            'sem_nbs_e_im' => ['codigoNbs' => null, 'inscricaoMunicipal' => null],
            'obra_por_endereco' => ['codigoTributacaoNacional' => '070202', 'obra' => new ObraDps(endereco: new EnderecoDps('3550308', '01001000', 'RUA DA OBRA', '100', 'CENTRO'))],
            'obra_por_cno' => ['codigoTributacaoNacional' => '070202', 'obra' => new ObraDps(cno: '123456789012', inscricaoImobiliaria: '0001234')],
            default => [],
        }]);

        ['xml' => $xml] = MontadorDps::paraAmbiente($ambiente)->montar($dados);

        ValidadorXsd::paraAmbiente($ambiente)->validarDps($xml);
        $this->addToAssertionCount(1);
    }

    #[Test]
    public function id_segue_o_formato_oficial(): void
    {
        ['id' => $id, 'xml' => $xml] = MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($this->dadosDps());

        // DPS + município(7) + tipo 2 (CNPJ) + CNPJ(14) + série(5) + número(15).
        $this->assertSame('DPS'.'3550308'.'2'.self::CNPJ_PRESTADOR.'00001'.'000000000000042', $id);
        $this->assertSame(45, strlen($id));
        $this->assertStringContainsString('<infDPS Id="'.$id.'">', $xml);
        $this->assertSame($id, IdentificadorDps::de('3550308', self::CNPJ_PRESTADOR, '1', 42));
    }

    #[Test]
    public function xml_e_utf8_sem_prefixo_e_escapa_texto(): void
    {
        $dados = $this->dadosDps(['descricao' => 'Manutenção & <suporte> "mensal"']);
        ['xml' => $xml] = MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO)->montar($dados);

        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString('<DPS xmlns="http://www.sped.fazenda.gov.br/nfse" versao="1.01">', $xml);
        $this->assertDoesNotMatchRegularExpression('/<\w+:/', $xml);
        $this->assertStringContainsString('Manutenção &amp; &lt;suporte&gt;', $xml);
    }

    #[Test]
    public function regras_da_sefin_para_me_no_simples(): void
    {
        $x = $this->xpath(MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($this->dadosDps(['issRetido' => true]))['xml']);

        $this->assertSame('1', $x->evaluate('string(//n:tpEmit)'));
        // tpEmit=1: o prestador não leva nome nem endereço (E0121, E0128).
        $this->assertSame(0, $x->query('//n:prest/n:xNome | //n:prest/n:end')->length);
        // opSimpNac=3 (ME/EPP) exige regApTribSN (E0166) e usa pTotTribSN (E0712).
        $this->assertSame('3', $x->evaluate('string(//n:opSimpNac)'));
        $this->assertSame('1', $x->evaluate('string(//n:regApTribSN)'));
        $this->assertSame('6.00', $x->evaluate('string(//n:totTrib/n:pTotTribSN)'));
        $this->assertSame('2', $x->evaluate('string(//n:tpRetISSQN)'));
        $this->assertSame('1500.00', $x->evaluate('string(//n:vServ)'));
    }

    #[Test]
    public function obra_vai_depois_do_servico_com_cno_ou_endereco(): void
    {
        $comEndereco = new ObraDps(endereco: new EnderecoDps('3550308', '01001000', 'RUA DA OBRA', '100', 'CENTRO', 'LOTE 3'));
        $x = $this->xpath(MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($this->dadosDps(['obra' => $comEndereco]))['xml']);

        $this->assertSame('obra', $x->query('//n:serv/n:cServ/following-sibling::*[1]')->item(0)?->localName);
        $this->assertSame('01001000', $x->evaluate('string(//n:obra/n:end/n:CEP)'));
        $this->assertSame('LOTE 3', $x->evaluate('string(//n:obra/n:end/n:xCpl)'));
        $this->assertSame(0, $x->query('//n:obra/n:cObra')->length);

        $this->expectException(\InvalidArgumentException::class);
        new ObraDps;
    }

    #[Test]
    public function leiaute_difere_entre_os_ambientes(): void
    {
        $restrita = $this->xpath(MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($this->dadosDps())['xml']);
        $producao = $this->xpath(MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO)->montar($this->dadosDps())['xml']);

        $this->assertSame('2', $restrita->evaluate('string(//n:tpAmb)'));
        $this->assertSame('1', $producao->evaluate('string(//n:tpAmb)'));
        $this->assertSame(1, $restrita->query('//n:finNFSe')->length);
        $this->assertSame(0, $producao->query('//n:finNFSe')->length);
        $this->assertSame('cNBS', $restrita->query('//n:cServ/n:cTribNac/following-sibling::*[1]')->item(0)?->localName);
        $this->assertSame('xDescServ', $producao->query('//n:cServ/n:cTribNac/following-sibling::*[1]')->item(0)?->localName);
        $this->assertSame(0, $producao->query('//n:indDest')->length);
    }

    #[Test]
    public function na_producao_restrita_indica_o_destinatario_depois_do_tomador_mesmo_sem_tomador(): void
    {
        $montador = MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA);
        $comTomador = $this->xpath($montador->montar($this->dadosDps())['xml']);
        $semTomador = $this->xpath($montador->montar($this->dadosDps(['tomador' => null]))['xml']);

        // Pacote de 24/11/2026: indDest logo após toma; 0 = destinatário é o tomador, sem o grupo dest.
        $this->assertSame('indDest', $comTomador->query('//n:infDPS/n:toma/following-sibling::*[1]')->item(0)?->localName);
        $this->assertSame('indDest', $semTomador->query('//n:infDPS/n:prest/following-sibling::*[1]')->item(0)?->localName);
        foreach ([$comTomador, $semTomador] as $xml) {
            $this->assertSame('0', $xml->evaluate('string(//n:infDPS/n:indDest)'));
            $this->assertSame(0, $xml->query('//n:dest')->length);
        }
    }

    #[Test]
    public function dado_fora_do_formato_e_barrado_antes_de_sair(): void
    {
        ['xml' => $xml] = MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($this->dadosDps(['codigoTributacaoNacional' => '1']));

        try {
            ValidadorXsd::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->validarDps($xml);
            $this->fail('Deveria recusar cTribNac com 1 dígito.');
        } catch (DpsInvalidaException $e) {
            $this->assertSame('DPS_INVALIDA', $e->getInternalErrorCode());
            $this->assertStringContainsString('cTribNac', implode(' ', $e->erros));
        }
    }

    #[Test]
    public function erro_do_xsd_nao_repete_o_valor_recusado(): void
    {
        $dados = $this->dadosDps(['tomador' => new TomadorDps('123', 'MARIA EXEMPLO')]);
        ['xml' => $xml] = MontadorDps::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->montar($dados);

        try {
            ValidadorXsd::paraAmbiente(AmbienteEmissaoEnum::PRODUCAO_RESTRITA)->validarDps($xml);
            $this->fail('Deveria recusar CPF com 3 dígitos.');
        } catch (DpsInvalidaException $e) {
            $this->assertStringContainsString('CPF', $e->getMessage());
            $this->assertStringNotContainsString("'123'", $e->getMessage());
            $this->assertStringContainsString('[omitido]', $e->getMessage());
        }
    }

    private function xpath(string $xml): DOMXPath
    {
        $doc = new DOMDocument;
        $doc->loadXML($xml);
        $x = new DOMXPath($doc);
        $x->registerNamespace('n', MontadorDps::NAMESPACE);

        return $x;
    }
}
