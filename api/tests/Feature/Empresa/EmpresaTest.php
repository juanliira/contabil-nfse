<?php

declare(strict_types=1);

namespace Tests\Feature\Empresa;

use App\Enums\Permissao\PapelEnum;
use App\Models\Empresa;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class EmpresaTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'cnpj' => '11.222.333/0001-81',
            'razaoSocial' => 'ACME TECNOLOGIA LTDA',
            'nomeFantasia' => 'Acme',
            'inscricaoMunicipal' => '1234567',
            'municipioIbge' => '3550308',
            'municipioNome' => 'São Paulo',
            'uf' => 'sp',
            'endereco' => ['logradouro' => 'Rua A', 'numero' => '10', 'cep' => '01001-000'],
            'anexoSimples' => 'III',
            'receitaInicial12m' => '120000.50',
            'emailsPadrao' => ['Financeiro@Acme.com'],
        ], $extra);
    }

    #[Test]
    public function equipe_cadastra_empresa_normalizando_campos(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        Sanctum::actingAs($equipe);

        $this->postJson($this->urlConta($equipe->conta, '/empresas'), $this->payload())
            ->assertCreated()
            ->assertJsonPath('payload.cnpj', '11222333000181')
            ->assertJsonPath('payload.uf', 'SP')
            ->assertJsonPath('payload.endereco.cep', '01001000')
            ->assertJsonPath('payload.receitaInicial12m', '120000.50')
            ->assertJsonPath('payload.emailsPadrao', ['financeiro@acme.com'])
            ->assertJsonPath('payload.ambienteEmissao', 'producao_restrita')
            ->assertJsonPath('payload.proximoNumeroDps', 1)
            ->assertJsonPath('payload.podeEmitir', false)
            ->assertJsonPath('payload.clientes', []);
    }

    #[Test]
    public function recusa_cnpj_invalido_e_repetido_no_mesmo_escritorio(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($dono);

        $this->postJson($this->urlConta($dono->conta, '/empresas'), $this->payload(['cnpj' => '11.222.333/0001-82']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cnpj'], 'erro.detalhes');

        $this->postJson($this->urlConta($dono->conta, '/empresas'), $this->payload())->assertCreated();
        $this->postJson($this->urlConta($dono->conta, '/empresas'), $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'CNPJ_EMPRESA_EM_USO');

        // Outro escritório pode atender a mesma empresa.
        $outro = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($outro);
        $this->postJson($this->urlConta($outro->conta, '/empresas'), $this->payload())->assertCreated();
    }

    #[Test]
    public function cliente_ve_so_as_empresas_vinculadas_e_nao_cadastra(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $dele = $this->criarEmpresa($dono, cliente: $cliente);
        $deOutro = $this->criarEmpresa($dono);
        Sanctum::actingAs($cliente);

        $this->getJson($this->urlConta($dono->conta, '/empresas'))
            ->assertOk()
            ->assertJsonCount(1, 'payload')
            ->assertJsonPath('payload.0.id', $dele->id);

        $this->getJson($this->urlEmpresa($dele))->assertOk()->assertJsonMissingPath('payload.clientes');
        $this->getJson($this->urlEmpresa($deOutro))->assertNotFound()->assertJsonPath('erro.codigo', 'EMPRESA_NAO_ENCONTRADA');

        $this->postJson($this->urlConta($dono->conta, '/empresas'), $this->payload())->assertForbidden();
        $this->putJson($this->urlEmpresa($dele), $this->payload())->assertForbidden();
    }

    #[Test]
    public function empresa_de_outro_escritorio_responde_404_mesmo_com_id_certo(): void
    {
        $donoA = $this->criarUsuario(PapelEnum::DONO);
        $donoB = $this->criarUsuario(PapelEnum::DONO);
        $empresaB = $this->criarEmpresa($donoB);
        Sanctum::actingAs($donoA);

        $this->getJson($this->urlConta($donoA->conta, "/empresas/{$empresaB->id}"))->assertNotFound();
        $this->putJson($this->urlConta($donoA->conta, "/empresas/{$empresaB->id}"), $this->payload())->assertNotFound();
    }

    #[Test]
    public function vincula_so_clientes_do_proprio_escritorio(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $colega = $this->criarUsuario(PapelEnum::EQUIPE, $dono->conta);
        $deOutraConta = $this->criarUsuario(PapelEnum::CLIENTE);
        $empresa = $this->criarEmpresa($dono);
        Sanctum::actingAs($dono);

        $this->putJson($this->urlEmpresa($empresa, '/clientes'), ['usuarioIds' => [$cliente->id]])
            ->assertOk()
            ->assertJsonPath('payload.clientes.0.id', $cliente->id);

        foreach ([$colega, $deOutraConta] as $invalido) {
            $this->putJson($this->urlEmpresa($empresa, '/clientes'), ['usuarioIds' => [$cliente->id, $invalido->id]])
                ->assertStatus(422)
                ->assertJsonPath('erro.codigo', 'OPERACAO_EMPRESA_NAO_PERMITIDA');
        }

        // A lista é a final: vazia desvincula.
        $this->putJson($this->urlEmpresa($empresa, '/clientes'), ['usuarioIds' => []])->assertOk()->assertJsonPath('payload.clientes', []);
    }

    #[Test]
    public function o_banco_recusa_vinculo_entre_contas_diferentes(): void
    {
        $donoA = $this->criarUsuario(PapelEnum::DONO);
        $clienteB = $this->criarUsuario(PapelEnum::CLIENTE);
        $empresaA = $this->criarEmpresa($donoA);

        // Mesmo burlando o service, a FK composta (conta_id, user_id) barra.
        $this->expectException(QueryException::class);
        $empresaA->usuarios()->attach($clienteB->id, ['conta_id' => $donoA->conta_id]);
    }

    #[Test]
    public function pendencias_dizem_o_que_falta_para_emitir(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $empresa = $this->criarEmpresa($dono, ['inscricao_municipal' => null, 'anexo_simples' => null]);
        Sanctum::actingAs($dono);

        $codigos = collect($this->getJson($this->urlEmpresa($empresa))->assertOk()->json('payload.pendencias'))->pluck('codigo')->all();

        $this->assertEqualsCanonicalizing(['SEM_CERTIFICADO', 'SEM_INSCRICAO_MUNICIPAL', 'SEM_ANEXO', 'SEM_ATIVIDADE'], $codigos);
    }

    #[Test]
    public function desativar_e_reativar_empresa(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $empresa = $this->criarEmpresa($dono);
        Sanctum::actingAs($dono);

        $this->patchJson($this->urlEmpresa($empresa, '/ativa'), ['ativa' => false])->assertOk()->assertJsonPath('payload.ativa', false);
        $this->getJson($this->urlConta($dono->conta, '/empresas?ativa=1'))->assertJsonCount(0, 'payload');
        $this->patchJson($this->urlEmpresa($empresa, '/ativa'), ['ativa' => true])->assertOk()->assertJsonPath('payload.ativa', true);
    }

    #[Test]
    public function busca_por_nome_ou_cnpj(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $this->criarEmpresa($dono, ['razao_social' => 'ALFA SERVICOS LTDA', 'cnpj' => '11222333000181']);
        $this->criarEmpresa($dono, ['razao_social' => 'BETA CONSULTORIA LTDA', 'cnpj' => EmpresaFactory::cnpjValido()]);
        Sanctum::actingAs($dono);

        $this->getJson($this->urlConta($dono->conta, '/empresas?busca=alfa'))->assertJsonCount(1, 'payload')->assertJsonPath('payload.0.razaoSocial', 'ALFA SERVICOS LTDA');
        $this->getJson($this->urlConta($dono->conta, '/empresas?busca=11.222.333'))->assertJsonCount(1, 'payload');
    }

    #[Test]
    public function consulta_cnpj_pela_interface_e_404_quando_nao_existe(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        Sanctum::actingAs($dono);

        $this->getJson($this->urlConta($dono->conta, '/empresas/consulta-cnpj/11222333000181'))
            ->assertOk()
            ->assertJsonPath('payload.razaoSocial', 'EMPRESA FICTICIA LTDA')
            ->assertJsonPath('payload.municipioIbge', '3550308');
        $this->getJson($this->urlConta($dono->conta, '/empresas/consulta-cnpj/11222333000000'))
            ->assertNotFound()
            ->assertJsonPath('erro.codigo', 'CNPJ_NAO_ENCONTRADO');

        Sanctum::actingAs($cliente);
        $this->getJson($this->urlConta($dono->conta, '/empresas/consulta-cnpj/11222333000181'))->assertForbidden();
    }

    #[Test]
    public function consulta_de_tomador_retorna_so_a_razao_social_para_cliente_vinculado(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $empresa = $this->criarEmpresa($dono, cliente: $cliente);
        $url = $this->urlEmpresa($empresa, '/tomadores/consulta-cnpj/11222333000181');

        Sanctum::actingAs($cliente);
        $this->getJson($url)->assertOk()->assertJsonPath('payload', ['razaoSocial' => 'EMPRESA FICTICIA LTDA']);
        $this->getJson($this->urlEmpresa($empresa, '/tomadores/consulta-cnpj/11222333000000'))
            ->assertNotFound()->assertJsonPath('erro.codigo', 'CNPJ_NAO_ENCONTRADO');

        Sanctum::actingAs($this->criarUsuario(PapelEnum::CLIENTE, $dono->conta));
        $this->getJson($url)->assertNotFound();
    }

    #[Test]
    public function numero_da_dps_nao_muda_pelo_formulario(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $empresa = $this->criarEmpresa($dono, ['cnpj' => '11222333000181']);
        Empresa::query()->whereKey($empresa->id)->update(['proximo_numero_dps' => 57]);
        Sanctum::actingAs($dono);

        $this->putJson($this->urlEmpresa($empresa), $this->payload(['proximoNumeroDps' => 1]))
            ->assertOk()
            ->assertJsonPath('payload.proximoNumeroDps', 57);
    }
}
