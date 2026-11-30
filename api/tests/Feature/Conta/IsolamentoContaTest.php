<?php

declare(strict_types=1);

namespace Tests\Feature\Conta;

use App\Enums\Permissao\PapelEnum;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class IsolamentoContaTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    #[Test]
    public function usuario_nao_acessa_outra_conta(): void
    {
        $donoA = $this->criarUsuario(PapelEnum::DONO);
        $contaB = $this->criarUsuario(PapelEnum::DONO)->conta;
        Sanctum::actingAs($donoA);

        $this->getJson($this->urlConta($contaB, '/usuarios'))
            ->assertForbidden()
            ->assertJsonPath('erro.mensagem', 'Você não tem acesso a esta conta.');

        // Conta inexistente responde igual (não vaza existência).
        $this->getJson('/api/conta/00000000-0000-0000-0000-000000000000/usuarios')->assertForbidden();
        $this->getJson('/api/conta/nao-e-uuid/usuarios')->assertForbidden();
    }

    #[Test]
    public function listagem_e_busca_ficam_presas_a_propria_conta(): void
    {
        $donoA = $this->criarUsuario(PapelEnum::DONO);
        $this->criarUsuario(PapelEnum::CLIENTE, $donoA->conta);
        $usuarioB = $this->criarUsuario(PapelEnum::CLIENTE);
        Sanctum::actingAs($donoA);

        $resposta = $this->getJson($this->urlConta($donoA->conta, '/usuarios'))->assertOk();
        $this->assertSame(2, $resposta->json('metadata.totalItens'));
        $this->assertNotContains($usuarioB->id, array_column($resposta->json('payload'), 'id'));

        // Id de outra conta usado na URL da própria conta: não encontrado.
        $this->getJson($this->urlConta($donoA->conta, "/usuarios/{$usuarioB->id}"))
            ->assertNotFound()
            ->assertJsonPath('erro.codigo', 'USUARIO_NAO_ENCONTRADO');
        $this->patchJson($this->urlConta($donoA->conta, "/usuarios/{$usuarioB->id}"), ['status' => 'inativo'])
            ->assertNotFound();
    }

    #[Test]
    public function usuario_desativado_perde_acesso_na_hora(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE);
        $cliente->forceFill(['status' => 'inativo'])->save();
        Sanctum::actingAs($cliente);

        $this->getJson($this->urlConta($cliente->conta))
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'USUARIO_INATIVO');
    }

    #[Test]
    public function email_nao_verificado_nao_entra_nas_rotas_da_conta(): void
    {
        $conta = Conta::factory()->create();
        $usuario = User::factory()->for($conta)->naoVerificado()->comDuasEtapas()->comPapel(PapelEnum::DONO)->create();
        Sanctum::actingAs($usuario);

        $this->getJson($this->urlConta($conta))
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'EMAIL_NAO_VERIFICADO');
    }

    #[Test]
    public function permissoes_de_uma_conta_nao_valem_em_outra(): void
    {
        // Mesmo nome de papel, contas diferentes: os papéis são por conta (teams).
        $equipeA = $this->criarUsuario(PapelEnum::EQUIPE);
        $clienteB = $this->criarUsuario(PapelEnum::CLIENTE);
        Sanctum::actingAs($clienteB);

        $this->getJson($this->urlConta($clienteB->conta, '/usuarios'))->assertForbidden();

        Sanctum::actingAs($equipeA);
        $this->getJson($this->urlConta($equipeA->conta, '/usuarios'))->assertOk();
        // A equipe do escritório A não vê a lista do escritório B.
        $this->getJson($this->urlConta($clienteB->conta, '/usuarios'))->assertForbidden();
    }

    #[Test]
    public function equipe_so_le_clientes_do_proprio_escritorio(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, $dono->conta);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        Sanctum::actingAs($equipe);
        $url = $this->urlConta($dono->conta, '/usuarios');

        $this->getJson($url)->assertOk()->assertJsonCount(1, 'payload')->assertJsonPath('payload.0.id', $cliente->id);
        $this->getJson($url.'?tipo=escritorio')->assertOk()->assertJsonPath('payload.0.id', $cliente->id);
        $this->getJson($url.'/'.$dono->id)->assertNotFound();
        $this->getJson($url.'/'.$cliente->id)->assertOk();
    }

    #[Test]
    public function lista_filtra_por_lado_escritorio_ou_cliente(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $this->criarUsuario(PapelEnum::EQUIPE, $dono->conta);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        Sanctum::actingAs($dono);

        $this->getJson($this->urlConta($dono->conta, '/usuarios?tipo=cliente'))
            ->assertOk()
            ->assertJsonCount(1, 'payload')
            ->assertJsonPath('payload.0.id', $cliente->id);
        $this->getJson($this->urlConta($dono->conta, '/usuarios?tipo=escritorio'))
            ->assertOk()
            ->assertJsonCount(2, 'payload');
    }
}
