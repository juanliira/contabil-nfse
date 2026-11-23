<?php

declare(strict_types=1);

namespace Tests\Feature\Usuario;

use App\Enums\Permissao\PapelEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class AtualizarUsuarioTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    #[Test]
    public function equipe_desativa_cliente_derrubando_tokens_e_sessoes(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $equipe->conta);
        $cliente->createToken('celular');
        DB::table('sessions')->insert(['id' => 'sessao-do-cliente', 'user_id' => $cliente->id, 'payload' => '', 'last_activity' => time()]);
        Sanctum::actingAs($equipe);

        $this->patchJson($this->urlConta($equipe->conta, "/usuarios/{$cliente->id}"), ['status' => 'inativo'])
            ->assertOk()
            ->assertJsonPath('payload.status', 'inativo');

        $this->assertSame(0, $cliente->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $cliente->id)->count());
    }

    #[Test]
    public function equipe_nao_mexe_em_colega_do_escritorio(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $colega = $this->criarUsuario(PapelEnum::EQUIPE, $equipe->conta);
        Sanctum::actingAs($equipe);

        $this->patchJson($this->urlConta($equipe->conta, "/usuarios/{$colega->id}"), ['status' => 'inativo'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_USUARIO_NAO_PERMITIDA');
        $this->assertTrue($colega->refresh()->estaAtivo());
    }

    #[Test]
    public function cliente_nao_vira_equipe_nem_o_contrario(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, $dono->conta);
        Sanctum::actingAs($dono);

        $this->patchJson($this->urlConta($dono->conta, "/usuarios/{$cliente->id}"), ['papel' => 'equipe'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_USUARIO_NAO_PERMITIDA');
        $this->patchJson($this->urlConta($dono->conta, "/usuarios/{$equipe->id}"), ['papel' => 'cliente'])
            ->assertStatus(422);
    }

    #[Test]
    public function ninguem_altera_o_dono_nem_a_si_mesmo(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, $dono->conta);

        Sanctum::actingAs($equipe);
        $this->patchJson($this->urlConta($dono->conta, "/usuarios/{$dono->id}"), ['status' => 'inativo'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_USUARIO_NAO_PERMITIDA');

        Sanctum::actingAs($dono);
        $this->patchJson($this->urlConta($dono->conta, "/usuarios/{$dono->id}"), ['status' => 'inativo'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_USUARIO_NAO_PERMITIDA');
    }

    #[Test]
    public function cliente_nao_altera_usuarios(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE);
        $outro = $this->criarUsuario(PapelEnum::CLIENTE, $cliente->conta);
        Sanctum::actingAs($cliente);

        $this->patchJson($this->urlConta($cliente->conta, "/usuarios/{$outro->id}"), ['status' => 'inativo'])
            ->assertForbidden();
    }
}
