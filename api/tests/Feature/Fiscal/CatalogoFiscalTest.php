<?php

declare(strict_types=1);

namespace Tests\Feature\Fiscal;

use App\Enums\Permissao\PapelEnum;
use App\Models\Empresa;
use App\Models\User;
use App\Services\Fiscal\CatalogoFiscal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class CatalogoFiscalTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    private User $dono;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
        $this->empresa = $this->criarEmpresa($this->dono);
        $this->actingAs($this->dono);
    }

    #[Test]
    public function catalogo_carregado_tem_o_tamanho_da_fonte_oficial(): void
    {
        $c = app(CatalogoFiscal::class);

        $this->assertNotNull($c->servico('010401'));
        $this->assertSame('01.04', $c->servico('010401')['item']);
        $this->assertSame('07.02', $c->servico('070202')['item']);
        $this->assertNull($c->servico('999999'));
        $this->assertSame(['115021000', '115022000', '115029000'], array_column($c->nbsDoItem('01.04'), 'codigo'));
        $this->assertTrue($c->nbsCombina('01.04', '115022000'));
        $this->assertFalse($c->nbsCombina('01.04', '101011100'));
    }

    #[Test]
    public function busca_por_nome_sem_acento_e_por_codigo(): void
    {
        $url = "/api/conta/{$this->dono->conta->external_id}/catalogo/servicos";

        $this->getJson($url.'?busca=programas computador')->assertOk()->assertJsonPath('payload.0.codigo', '010401');
        $this->getJson($url.'?busca=elaboracao programas')->assertOk()->assertJsonPath('payload.0.codigo', '010401');
        $this->getJson($url.'?busca=07.02.02')->assertOk()->assertJsonPath('payload.0.codigo', '070202')->assertJsonPath('payload.0.exigeObra', true);
        $this->getJson($url.'?busca=x')->assertOk()->assertJsonCount(0, 'payload');

        $this->getJson($url.'/010401')->assertOk()->assertJsonCount(3, 'payload.nbs')->assertJsonPath('payload.nbs.1.codigo', '115022000');
        $this->getJson($url.'/999999')->assertNotFound();
    }

    #[Test]
    public function cliente_nao_usa_o_catalogo(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->actingAs($cliente)->getJson("/api/conta/{$this->dono->conta->external_id}/catalogo/servicos?busca=programas")->assertForbidden();
    }

    #[Test]
    public function atividade_tira_o_item_do_codigo_e_recusa_o_que_nao_existe(): void
    {
        $url = $this->urlEmpresa($this->empresa, '/atividades');

        $this->postJson($url, ['codigoTributacaoNacional' => '01.04.01', 'descricao' => 'Software', 'nbs' => '115022000'])
            ->assertCreated()->assertJsonPath('payload.itemListaServico', '01.04');

        $this->postJson($url, ['codigoTributacaoNacional' => '019999', 'descricao' => 'Inventado'])
            ->assertStatus(422)->assertJsonValidationErrors('codigoTributacaoNacional', 'erro.detalhes');
        $this->postJson($url, ['codigoTributacaoNacional' => '010401', 'itemListaServico' => '07.02', 'descricao' => 'Item errado'])
            ->assertStatus(422)->assertJsonValidationErrors('itemListaServico', 'erro.detalhes');
        $this->postJson($url, ['codigoTributacaoNacional' => '010401', 'nbs' => '101011100', 'descricao' => 'NBS de obra'])
            ->assertStatus(422)->assertJsonPath('erro.detalhes.nbs.0', 'Este NBS não é do item 01.04. Os do item: 115021000, 115022000, 115029000.');
        $this->postJson($url, ['codigoTributacaoNacional' => '010401', 'nbs' => '999999999', 'descricao' => 'NBS inventado'])
            ->assertStatus(422)->assertJsonPath('erro.detalhes.nbs.0', 'Este NBS não existe na tabela oficial (NBS 2.0).');
    }
}
