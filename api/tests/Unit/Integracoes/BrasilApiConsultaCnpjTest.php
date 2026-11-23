<?php

declare(strict_types=1);

namespace Tests\Unit\Integracoes;

use App\Exceptions\Empresa\ConsultaCnpjIndisponivelException;
use App\Integrations\Cnpj\BrasilApiConsultaCnpj;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrasilApiConsultaCnpjTest extends TestCase
{
    #[Test]
    public function traduz_a_resposta_para_o_formato_do_sistema(): void
    {
        Http::fake(['*/api/cnpj/v1/11222333000181' => Http::response([
            'razao_social' => 'ACME LTDA',
            'nome_fantasia' => '',
            'codigo_municipio_ibge' => 3550308,
            'municipio' => 'SAO PAULO',
            'uf' => 'SP',
            'descricao_tipo_de_logradouro' => 'RUA',
            'logradouro' => 'DAS FLORES',
            'numero' => '10',
            'complemento' => '',
            'bairro' => 'CENTRO',
            'cep' => '01001-000',
            'cnae_fiscal' => 6201501,
            'cnae_fiscal_descricao' => 'Desenvolvimento de programas',
            'cnaes_secundarios' => [['codigo' => 6202300, 'descricao' => 'Customização']],
            'descricao_situacao_cadastral' => 'ATIVA',
        ])]);

        $dados = (new BrasilApiConsultaCnpj)->consultar('11222333000181');

        $this->assertSame('ACME LTDA', $dados->razaoSocial);
        $this->assertNull($dados->nomeFantasia);
        $this->assertSame('3550308', $dados->municipioIbge);
        $this->assertSame('RUA DAS FLORES', $dados->endereco['logradouro']);
        $this->assertSame('01001000', $dados->endereco['cep']);
        $this->assertSame(['6201501', '6202300'], array_column($dados->cnaes, 'codigo'));
    }

    #[Test]
    public function cnpj_inexistente_e_null_e_fora_do_ar_e_erro_de_dominio(): void
    {
        Http::fake([
            '*/api/cnpj/v1/11222333000181' => Http::response(['message' => 'não encontrado'], 404),
            '*/api/cnpj/v1/99888777000155' => Http::response('erro', 502),
        ]);

        $this->assertNull((new BrasilApiConsultaCnpj)->consultar('11222333000181'));

        $this->expectException(ConsultaCnpjIndisponivelException::class);
        (new BrasilApiConsultaCnpj)->consultar('99888777000155');
    }
}
