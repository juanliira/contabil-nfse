<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Permissao\PermissoesEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    #[Test]
    public function cliente_sem_duas_etapas_entra_direto_e_recebe_permissoes_do_papel(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'cliente@x.com']);

        $resposta = $this->postJson('/api/login', ['email' => 'CLIENTE@x.com', 'senha' => 'password']);

        $resposta->assertOk()
            ->assertJsonPath('payload.id', $cliente->id)
            ->assertJsonPath('payload.tipo', 'cliente')
            ->assertJsonPath('payload.conta.papel', 'cliente')
            ->assertJsonPath('payload.conta.externalId', $cliente->conta->external_id)
            ->assertJsonPath('payload.duasEtapas.ativa', false)
            ->assertJsonPath('payload.duasEtapas.obrigatoria', false);

        $this->assertEqualsCanonicalizing(
            PermissoesEnum::paraPapel(PapelEnum::CLIENTE),
            $resposta->json('payload.conta.permissoes'),
        );
        $this->assertAuthenticatedAs($cliente);
    }

    #[Test]
    public function com_duas_etapas_a_senha_sozinha_nao_autentica(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, atributos: ['email' => 'equipe@x.com']);

        $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])
            ->assertOk()
            ->assertJsonPath('payload.duasEtapasPendente', true)
            ->assertJsonMissingPath('payload.id');

        $this->assertGuest('web');
        $this->getJson('/api/user')->assertUnauthorized();

        $this->postJson('/api/login/duas-etapas', ['codigo' => $this->codigoAtual($equipe)])
            ->assertOk()
            ->assertJsonPath('payload.id', $equipe->id)
            ->assertJsonPath('payload.duasEtapas.ativa', true);

        $this->assertAuthenticatedAs($equipe);
    }

    #[Test]
    public function codigo_errado_nao_entra_e_cinco_erros_voltam_para_a_senha(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, atributos: ['email' => 'equipe@x.com']);
        $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])->assertOk();

        foreach (range(1, 5) as $ignorado) {
            $this->postJson('/api/login/duas-etapas', ['codigo' => '000000'])
                ->assertStatus(422)
                ->assertJsonPath('erro.codigo', 'CODIGO_DUAS_ETAPAS_INVALIDO');
        }

        // Mesmo o código certo não vale mais: o desafio acabou.
        $this->postJson('/api/login/duas-etapas', ['codigo' => $this->codigoAtual($equipe)])
            ->assertUnauthorized()
            ->assertJsonPath('erro.codigo', 'DESAFIO_LOGIN_EXPIRADO');
        $this->assertGuest('web');
    }

    #[Test]
    public function dez_codigos_errados_bloqueiam_a_pessoa_mesmo_recomecando_o_desafio(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, atributos: ['email' => 'equipe@x.com']);

        // Duas rodadas de 5 erros (cada rodada termina o desafio e recomeça pela senha).
        foreach (range(1, 2) as $ignorado) {
            $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])->assertOk();
            foreach (range(1, 5) as $ignorado2) {
                $this->postJson('/api/login/duas-etapas', ['codigo' => '000000'])->assertStatus(422);
            }
        }

        $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])->assertOk();
        $this->postJson('/api/login/duas-etapas', ['codigo' => $this->codigoAtual($equipe)])
            ->assertStatus(429)
            ->assertJsonPath('erro.codigo', 'MUITAS_TENTATIVAS_DUAS_ETAPAS');
        $this->assertGuest('web');
    }

    #[Test]
    public function codigo_sem_ter_passado_pela_senha_e_recusado(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);

        $this->postJson('/api/login/duas-etapas', ['codigo' => $this->codigoAtual($equipe)])
            ->assertUnauthorized()
            ->assertJsonPath('erro.codigo', 'DESAFIO_LOGIN_EXPIRADO');
    }

    #[Test]
    public function desafio_vence_depois_do_prazo(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, atributos: ['email' => 'equipe@x.com']);
        $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])->assertOk();

        $this->travel(6)->minutes();

        $this->postJson('/api/login/duas-etapas', ['codigo' => $this->codigoAtual($equipe)])
            ->assertUnauthorized()
            ->assertJsonPath('erro.codigo', 'DESAFIO_LOGIN_EXPIRADO');
    }

    #[Test]
    public function senha_errada_retorna_401_sem_revelar_se_o_email_existe(): void
    {
        $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'c@x.com']);

        $existe = $this->postJson('/api/login', ['email' => 'c@x.com', 'senha' => 'errada'])
            ->assertUnauthorized()
            ->assertJsonPath('erro.codigo', 'NAO_AUTORIZADO');
        $naoExiste = $this->postJson('/api/login', ['email' => 'ninguem@x.com', 'senha' => 'errada'])
            ->assertUnauthorized();

        $this->assertSame($existe->json('erro.mensagem'), $naoExiste->json('erro.mensagem'));
    }

    #[Test]
    public function convidado_sem_senha_nao_entra(): void
    {
        User::factory()->convidado()->create(['email' => 'conv@x.com']);

        $this->postJson('/api/login', ['email' => 'conv@x.com', 'senha' => ''])
            ->assertStatus(422);
        $this->postJson('/api/login', ['email' => 'conv@x.com', 'senha' => 'qualquer'])
            ->assertUnauthorized();
    }

    #[Test]
    public function usuario_inativo_e_barrado(): void
    {
        $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'i@x.com', 'status' => 'inativo']);

        $this->postJson('/api/login', ['email' => 'i@x.com', 'senha' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'USUARIO_INATIVO');
        $this->assertGuest('web');
    }
}
