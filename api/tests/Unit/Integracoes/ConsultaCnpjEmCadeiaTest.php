<?php

declare(strict_types=1);

namespace Tests\Unit\Integracoes;

use App\Exceptions\Empresa\ConsultaCnpjIndisponivelException;
use App\Integrations\Cnpj\BrasilApiConsultaCnpj;
use App\Integrations\Cnpj\ConsultaCnpjEmCadeia;
use App\Integrations\Cnpj\ReceitaWsConsultaCnpj;
use App\Integrations\Ibge\IbgeMunicipios;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConsultaCnpjEmCadeiaTest extends TestCase
{
    private const string CNPJ = '11222333000181';

    private function cadeia(): ConsultaCnpjEmCadeia
    {
        return new ConsultaCnpjEmCadeia([new BrasilApiConsultaCnpj, new ReceitaWsConsultaCnpj], new IbgeMunicipios);
    }

    private function respostaReceitaWs(array $extra = []): array
    {
        return array_merge([
            'status' => 'OK',
            'nome' => 'CONSTRUTORA EXEMPLO LTDA',
            'fantasia' => '',
            'municipio' => 'CABEDELO',
            'uf' => 'PB',
            'logradouro' => 'AV EXEMPLO',
            'numero' => '10',
            'complemento' => '',
            'bairro' => 'CENTRO',
            'cep' => '58.310-000',
            'atividade_principal' => [['code' => '41.20-4-00', 'text' => 'Construção de edifícios']],
            'atividades_secundarias' => [['code' => '00.00-0-00', 'text' => 'Não informada']],
            'situacao' => 'ATIVA',
        ], $extra);
    }

    #[Test]
    public function brasilapi_fora_do_ar_cai_na_receitaws_e_completa_o_codigo_ibge(): void
    {
        Cache::flush();
        Http::fake([
            'brasilapi.com.br/*' => Http::response(['message' => 'Serviço de consulta de CNPJ temporariamente indisponível.'], 503),
            'receitaws.com.br/*' => Http::response($this->respostaReceitaWs()),
            'servicodados.ibge.gov.br/*' => Http::response([
                ['municipio-id' => 2503209, 'municipio-nome' => 'Cabedelo'],
                ['municipio-id' => 2507507, 'municipio-nome' => 'João Pessoa'],
            ]),
        ]);

        $dados = $this->cadeia()->consultar(self::CNPJ);

        $this->assertSame('CONSTRUTORA EXEMPLO LTDA', $dados->razaoSocial);
        $this->assertSame('2503209', $dados->municipioIbge);
        $this->assertSame('58310000', $dados->endereco['cep']);
        $this->assertSame(['4120400'], array_column($dados->cnaes, 'codigo'));

        // A lista do IBGE fica em cache: a segunda consulta da mesma UF não chama o IBGE.
        $this->cadeia()->consultar(self::CNPJ);
        Http::assertSentCount(5);
    }

    #[Test]
    public function nao_encontrado_na_primeira_fonte_tenta_a_segunda(): void
    {
        Http::fake([
            'brasilapi.com.br/*' => Http::response(['message' => 'CNPJ não encontrado'], 404),
            'receitaws.com.br/*' => Http::response($this->respostaReceitaWs(['municipio' => 'JOAO PESSOA'])),
            'servicodados.ibge.gov.br/*' => Http::response([['municipio-id' => 2507507, 'municipio-nome' => 'João Pessoa']]),
        ]);

        $this->assertSame('2507507', $this->cadeia()->consultar(self::CNPJ)?->municipioIbge);
    }

    #[Test]
    public function nenhuma_fonte_encontra_e_null(): void
    {
        Http::fake([
            'brasilapi.com.br/*' => Http::response([], 404),
            'receitaws.com.br/*' => Http::response(['status' => 'ERROR', 'message' => 'CNPJ inválido']),
        ]);

        $this->assertNull($this->cadeia()->consultar(self::CNPJ));
    }

    #[Test]
    public function todas_as_fontes_fora_do_ar_e_indisponivel(): void
    {
        Http::fake([
            'brasilapi.com.br/*' => Http::response([], 503),
            'receitaws.com.br/*' => Http::response('Too many requests', 429),
        ]);

        $this->expectException(ConsultaCnpjIndisponivelException::class);
        $this->cadeia()->consultar(self::CNPJ);
    }

    #[Test]
    public function ibge_fora_do_ar_nao_derruba_a_consulta(): void
    {
        Cache::flush();
        Http::fake([
            'brasilapi.com.br/*' => Http::response([], 503),
            'receitaws.com.br/*' => Http::response($this->respostaReceitaWs()),
            'servicodados.ibge.gov.br/*' => Http::response('erro', 500),
        ]);

        $dados = $this->cadeia()->consultar(self::CNPJ);

        $this->assertSame('CONSTRUTORA EXEMPLO LTDA', $dados->razaoSocial);
        $this->assertNull($dados->municipioIbge);
    }
}
