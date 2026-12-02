<?php

declare(strict_types=1);

namespace Tests\Feature\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\SefinNacional\SefinNacionalEmissor;
use App\Integrations\Nfse\SituacaoConsultaDpsEnum;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Services\Certificado\CredencialCertificado;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Request as Psr7Request;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaDps;
use Tests\TestCase;

class SefinNacionalEmissorTest extends TestCase
{
    use CriaDps;

    private const string URL = 'https://sefin.producaorestrita.nfse.gov.br/API/SefinNacional';

    private const string ID_DPS = 'DPS355030821122233300018100001000000000000042';

    private const string CHAVE = '35503082211222333000181000000000004226110000000001';

    private static ?CredencialCertificado $credencial = null;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        // Gerar a chave RSA é o passo lento: uma só para a classe toda.
        self::$credencial ??= $this->credencialDeTeste();
    }

    private function emitir(): ResultadoEmissao
    {
        return (new SefinNacionalEmissor)->emitir('<DPS>assinada</DPS>', self::ID_DPS, AmbienteEmissaoEnum::PRODUCAO_RESTRITA, self::$credencial);
    }

    private static function gzB64(string $xml): string
    {
        return base64_encode((string) gzencode($xml));
    }

    #[Test]
    public function autorizada_devolve_chave_e_xml_descompactado(): void
    {
        $xmlNfse = '<NFSe><infNFSe Id="NFS'.self::CHAVE.'"/></NFSe>';
        Http::fake([self::URL.'/nfse' => Http::response([
            'tipoAmbiente' => 2, 'idDps' => self::ID_DPS, 'chaveAcesso' => self::CHAVE,
            'nfseXmlGZipB64' => self::gzB64($xmlNfse), 'alertas' => [['codigo' => 'A0001', 'descricao' => 'Aviso']],
        ], 201)]);

        $resultado = $this->emitir();

        $this->assertSame(SituacaoEmissaoEnum::AUTORIZADA, $resultado->situacao);
        $this->assertSame(self::CHAVE, $resultado->chaveAcesso);
        $this->assertSame($xmlNfse, $resultado->xmlNfse);
        $this->assertSame('A0001', $resultado->alertas[0]->codigo);

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'POST'
                && $request->url() === self::URL.'/nfse'
                && gzdecode((string) base64_decode($request['dpsXmlGZipB64'], true)) === '<DPS>assinada</DPS>';
        });
    }

    #[Test]
    public function sem_campo_chave_usa_o_id_do_xml_da_nota(): void
    {
        Http::fake([self::URL.'/nfse' => Http::response(['nfseXmlGZipB64' => self::gzB64('<NFSe><infNFSe versao="1.01" Id="NFS'.self::CHAVE.'"/></NFSe>')], 201)]);

        $this->assertSame(self::CHAVE, $this->emitir()->chaveAcesso);
    }

    #[Test]
    public function sucesso_sem_chave_nenhuma_fica_incerta(): void
    {
        Http::fake([self::URL.'/nfse' => Http::response(['tipoAmbiente' => 2], 200)]);

        $this->assertSame(SituacaoEmissaoEnum::INCERTA, $this->emitir()->situacao);
    }

    #[Test]
    public function rejeitada_traz_os_codigos_mesmo_com_maiusculas(): void
    {
        Http::fake([self::URL.'/nfse' => Http::response(['Erros' => [
            ['Codigo' => 'E0166', 'Descricao' => 'Regime de apuração não informado.', 'Complemento' => null],
            ['codigo' => 'E0712', 'descricao' => 'Use pTotTribSN.'],
        ]], 400)]);

        $resultado = $this->emitir();

        $this->assertSame(SituacaoEmissaoEnum::REJEITADA, $resultado->situacao);
        $this->assertSame(['E0166', 'E0712'], $resultado->codigosDeErro());
        $this->assertNull($resultado->chaveAcesso);
    }

    #[Test]
    public function erro_no_singular_como_a_sefin_responde(): void
    {
        Http::fake([self::URL.'/nfse' => Http::response(['tipoAmbiente' => 2, 'erro' => ['codigo' => 'E0037', 'descricao' => 'Município não aderente.']], 400)]);

        $this->assertSame(['E0037'], $this->emitir()->codigosDeErro());
    }

    #[Test]
    public function e0014_e_duplicada(): void
    {
        Http::fake([self::URL.'/nfse' => Http::response(['erros' => ['Codigo' => 'E0014', 'Descricao' => 'DPS já gerou NFS-e.']], 400)]);

        $resultado = $this->emitir();

        $this->assertSame(SituacaoEmissaoEnum::DUPLICADA, $resultado->situacao);
        $this->assertSame(['E0014'], $resultado->codigosDeErro());
    }

    #[Test]
    public function tempo_esgotado_fica_incerta_sem_reenviar(): void
    {
        Http::fake(fn (Request $request) => Create::rejectionFor(new ConnectException('cURL error 28: Operation timed out', new Psr7Request('POST', $request->url()))));

        $resultado = $this->emitir();

        $this->assertSame(SituacaoEmissaoEnum::INCERTA, $resultado->situacao);
        $this->assertNotNull($resultado->motivoIncerteza);
        // Nada de nova tentativa automática: repetir sem consultar pode duplicar (RN4).
        Http::assertSentCount(1);
    }

    #[Test]
    public function erro_5xx_fica_incerta(): void
    {
        Http::fake([self::URL.'/nfse' => Http::response('Service Unavailable', 503)]);

        $this->assertSame(SituacaoEmissaoEnum::INCERTA, $this->emitir()->situacao);
    }

    #[Test]
    public function certificado_recusado_e_rejeitada_com_motivo_claro(): void
    {
        Http::fake([self::URL.'/nfse' => Http::response('', 403)]);

        $resultado = $this->emitir();

        $this->assertSame(SituacaoEmissaoEnum::REJEITADA, $resultado->situacao);
        $this->assertSame(['HTTP403'], $resultado->codigosDeErro());
        $this->assertStringContainsString('certificado', $resultado->erros[0]->descricao);
    }

    #[Test]
    public function consulta_da_dps_distingue_gerada_inexistente_e_sem_resposta(): void
    {
        $emissor = new SefinNacionalEmissor;
        $ambiente = AmbienteEmissaoEnum::PRODUCAO_RESTRITA;

        // A rota pede os 42 dígitos, sem o prefixo "DPS": com ele, a produção restrita responde E2400
        // desde o fim de 11/2026 (a produção aceita os dois).
        Http::fake([self::URL.'/dps/'.substr(self::ID_DPS, 3) => Http::sequence()
            ->push(['idDps' => self::ID_DPS, 'chaveAcesso' => self::CHAVE], 200)
            ->push(['tipoAmbiente' => 2, 'erro' => [
                'codigo' => 'E2404',
                'descricao' => 'Não foi gerada uma NFS-e com o identificador de DPS informado',
            ]], 404)
            ->push('', 404)
            ->push('', 500)]);

        $gerada = $emissor->consultarDps(self::ID_DPS, $ambiente, self::$credencial);
        $this->assertSame(SituacaoConsultaDpsEnum::GEROU_NFSE, $gerada->situacao);
        $this->assertSame(self::CHAVE, $gerada->chaveAcesso);
        $this->assertSame(SituacaoConsultaDpsEnum::NAO_ENCONTRADA, $emissor->consultarDps(self::ID_DPS, $ambiente, self::$credencial)->situacao);
        $this->assertSame(SituacaoConsultaDpsEnum::SEM_RESPOSTA, $emissor->consultarDps(self::ID_DPS, $ambiente, self::$credencial)->situacao);
        $this->assertSame(SituacaoConsultaDpsEnum::SEM_RESPOSTA, $emissor->consultarDps(self::ID_DPS, $ambiente, self::$credencial)->situacao);
    }

    #[Test]
    public function consulta_a_nota_pela_chave_e_o_convenio(): void
    {
        Http::fake([
            self::URL.'/nfse/'.self::CHAVE => Http::response(['chaveAcesso' => self::CHAVE, 'nfseXmlGZipB64' => self::gzB64('<NFSe/>')]),
            'https://adn.producaorestrita.nfse.gov.br/parametrizacao/3550308/convenio' => Http::response(['parametrosConvenio' => ['aderenteEmissorNacional' => 1]]),
        ]);
        $emissor = new SefinNacionalEmissor;

        $nota = $emissor->consultarNfse(self::CHAVE, AmbienteEmissaoEnum::PRODUCAO_RESTRITA, self::$credencial);
        $convenio = $emissor->consultarConvenio('3550308', AmbienteEmissaoEnum::PRODUCAO_RESTRITA, self::$credencial);

        $this->assertSame('<NFSe/>', $nota->xmlNfse);
        $this->assertSame(1, $convenio['parametrosConvenio']['aderenteEmissorNacional']);
    }

    #[Test]
    public function evento_registrado_rejeitado_e_sem_resposta(): void
    {
        $emissor = new SefinNacionalEmissor;
        $ambiente = AmbienteEmissaoEnum::PRODUCAO_RESTRITA;
        Http::fake([self::URL.'/nfse/'.self::CHAVE.'/eventos' => Http::sequence()
            ->push(['eventoXmlGZipB64' => self::gzB64(self::xmlEvento())], 201)
            ->push(['erro' => ['codigo' => 'E1801', 'descricao' => 'Prazo expirado.']], 400)
            ->push('', 504)]);

        $ok = $emissor->registrarEvento(self::CHAVE, '<pedRegEvento/>', $ambiente, self::$credencial);
        $this->assertTrue($ok->registrado());
        $this->assertSame(self::xmlEvento(), $ok->xmlEvento);
        $this->assertSame('E1801', $emissor->registrarEvento(self::CHAVE, '<pedRegEvento/>', $ambiente, self::$credencial)->erros[0]->codigo);
        $this->assertSame('incerto', $emissor->registrarEvento(self::CHAVE, '<pedRegEvento/>', $ambiente, self::$credencial)->situacao);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && gzdecode((string) base64_decode((string) $r['pedidoRegistroEventoXmlGZipB64'], true)) === '<pedRegEvento/>');
    }

    #[Test]
    public function consulta_se_o_evento_existe(): void
    {
        Http::fake([self::URL.'/nfse/'.self::CHAVE.'/eventos/101101/1' => Http::sequence()
            ->push(['eventos' => [[
                'chaveAcesso' => self::CHAVE,
                'tipoEvento' => 101101,
                'numeroPedidoRegistroEvento' => 1,
                'arquivoXml' => base64_encode(self::gzB64(self::xmlEvento())),
            ]]], 200)
            ->push(['eventos' => []], 200)
            ->push('', 404)
            ->push('', 500)]);
        $emissor = new SefinNacionalEmissor;
        $ambiente = AmbienteEmissaoEnum::PRODUCAO_RESTRITA;

        $this->assertSame(self::xmlEvento(), $emissor->consultarEvento(self::CHAVE, '101101', $ambiente, self::$credencial)->xmlEvento);
        $this->assertSame('nao_encontrado', $emissor->consultarEvento(self::CHAVE, '101101', $ambiente, self::$credencial)->situacao);
        for ($i = 0; $i < 2; $i++) {
            $this->assertSame('incerto', $emissor->consultarEvento(self::CHAVE, '101101', $ambiente, self::$credencial)->situacao);
        }
    }

    #[Test]
    public function consulta_evento_de_substituicao_pela_chave_da_nota_original(): void
    {
        $xml = '<evento xmlns="http://www.sped.fazenda.gov.br/nfse"><infEvento Id="EVT'.self::CHAVE.'105102001">'
            .'<pedRegEvento><infPedReg><chNFSe>'.self::CHAVE.'</chNFSe><e105102><chSubstituta>'.str_repeat('9', 50)
            .'</chSubstituta></e105102></infPedReg></pedRegEvento></infEvento></evento>';
        Http::fake([self::URL.'/nfse/'.self::CHAVE.'/eventos/105102/1' => Http::sequence()
            ->push(['eventoXmlGZipB64' => self::gzB64(self::xmlEvento())])
            ->push(['eventoXmlGZipB64' => self::gzB64($xml)])]);

        $emissor = new SefinNacionalEmissor;
        $ambiente = AmbienteEmissaoEnum::PRODUCAO_RESTRITA;
        $this->assertSame('incerto', $emissor->consultarEvento(self::CHAVE, '105102', $ambiente, self::$credencial)->situacao);
        $this->assertSame($xml, $emissor->consultarEvento(self::CHAVE, '105102', $ambiente, self::$credencial)->xmlEvento);
    }

    private static function xmlEvento(): string
    {
        return '<evento xmlns="http://www.sped.fazenda.gov.br/nfse"><infEvento Id="EVT'.self::CHAVE.'101101001">'
            .'<dhProc>2026-11-25T12:46:00-03:00</dhProc><pedRegEvento><infPedReg><chNFSe>'.self::CHAVE
            .'</chNFSe><e101101><cMotivo>1</cMotivo><xMotivo>Erro na emissão</xMotivo></e101101></infPedReg></pedRegEvento></infEvento></evento>';
    }

    #[Test]
    public function producao_usa_a_url_de_producao(): void
    {
        Http::fake(['https://sefin.nfse.gov.br/SefinNacional/nfse' => Http::response(['chaveAcesso' => self::CHAVE], 201)]);

        $resultado = (new SefinNacionalEmissor)->emitir('<DPS/>', self::ID_DPS, AmbienteEmissaoEnum::PRODUCAO, self::$credencial);

        $this->assertTrue($resultado->autorizada());
    }

    #[Test]
    public function log_nao_leva_dado_da_nota_nem_do_certificado(): void
    {
        $mensagens = [];
        Event::listen(MessageLogged::class, function (MessageLogged $m) use (&$mensagens): void {
            $mensagens[] = $m->message.json_encode($m->context);
        });
        Http::fake([self::URL.'/nfse' => Http::response(['erros' => [['Codigo' => 'E0233', 'Descricao' => 'Tomador 11444777000161 sem nome.']]], 400)]);

        $this->emitir();

        $log = implode("\n", $mensagens);
        $this->assertStringContainsString('E0233', $log);
        $this->assertStringNotContainsString('11444777000161', $log);
        $this->assertStringNotContainsString(self::ID_DPS, $log);
        $this->assertStringNotContainsString('PRIVATE KEY', $log);
        $this->assertStringNotContainsString('assinada', $log);
    }
}
