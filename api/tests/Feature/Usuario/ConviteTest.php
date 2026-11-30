<?php

declare(strict_types=1);

namespace Tests\Feature\Usuario;

use App\Enums\Permissao\PapelEnum;
use App\Mail\ConviteUsuarioMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class ConviteTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    private function convidar(User $autor, array $dados = []): TestResponse
    {
        Sanctum::actingAs($autor);

        return $this->postJson($this->urlConta($autor->conta, '/usuarios'), array_merge([
            'nome' => 'João Cliente',
            'email' => 'joao@x.com',
            'papel' => 'cliente',
        ], $dados));
    }

    private function tokenDoConvite(): string
    {
        $token = null;
        Mail::assertQueued(ConviteUsuarioMail::class, function (ConviteUsuarioMail $mail) use (&$token) {
            $token = $mail->token;

            return true;
        });

        return $token;
    }

    #[Test]
    public function equipe_convida_cliente_e_convite_e_enviado(): void
    {
        Mail::fake();
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);

        $this->convidar($equipe)
            ->assertCreated()
            ->assertJsonPath('payload.status', 'convidado')
            ->assertJsonPath('payload.papel', 'cliente')
            ->assertJsonPath('payload.tipo', 'cliente');

        $convidado = User::query()->withoutGlobalScope('conta')->where('email', 'joao@x.com')->firstOrFail();
        $this->assertSame($equipe->conta_id, $convidado->conta_id);
        $this->assertNull($convidado->password);
        Mail::assertQueued(ConviteUsuarioMail::class, fn (ConviteUsuarioMail $m) => $m->hasTo('joao@x.com')
            && parse_url($m->content()->with['link'], PHP_URL_QUERY) === null
            && parse_url($m->content()->with['link'], PHP_URL_FRAGMENT) === 'token='.rawurlencode($m->token));
    }

    #[Test]
    public function aceitar_convite_ativa_usuario_e_nao_aceita_reuso(): void
    {
        Mail::fake();
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $this->convidar($dono)->assertCreated();
        $token = $this->tokenDoConvite();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/auth/convite?token='.rawurlencode($token))
            ->assertUnprocessable()->assertJsonValidationErrorFor('token', 'erro.detalhes');
        $this->postJson('/api/auth/aceitar-convite?token='.rawurlencode($token), [
            'senha' => 'novaSenha123', 'senha_confirmation' => 'novaSenha123', 'aceiteTermos' => true,
        ])->assertUnprocessable()->assertJsonValidationErrorFor('token', 'erro.detalhes');

        $this->postJson('/api/auth/convite', ['token' => $token])
            ->assertOk()
            ->assertJsonPath('payload.email', 'joao@x.com')
            ->assertJsonPath('payload.tipo', 'cliente')
            ->assertJsonPath('payload.conta.nome', $dono->conta->nome);

        $this->postJson('/api/auth/aceitar-convite', [
            'token' => $token,
            'senha' => 'novaSenha123',
            'senha_confirmation' => 'novaSenha123',
        ])->assertStatus(422)->assertJsonValidationErrorFor('aceiteTermos', 'erro.detalhes');

        $this->postJson('/api/auth/aceitar-convite', [
            'token' => $token,
            'senha' => 'novaSenha123',
            'senha_confirmation' => 'novaSenha123',
            'aceiteTermos' => true,
        ])->assertOk()->assertJsonPath('payload.conta.papel', 'cliente');

        $convidado = User::query()->withoutGlobalScope('conta')->where('email', 'joao@x.com')->firstOrFail();
        $this->assertTrue($convidado->estaAtivo());
        $this->assertNotNull($convidado->email_verified_at);
        $this->assertNotNull($convidado->aceitou_termos_em);
        $this->assertSame(config('legal.versao_termos'), $convidado->versao_termos);

        $this->postJson('/api/auth/aceitar-convite', [
            'token' => $token,
            'senha' => 'outraSenha123',
            'senha_confirmation' => 'outraSenha123',
            'aceiteTermos' => true,
        ])->assertStatus(422)->assertJsonPath('erro.codigo', 'TOKEN_INVALIDO');
    }

    #[Test]
    public function cliente_nao_pode_convidar(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE);

        $this->convidar($cliente)->assertForbidden()->assertJsonPath('erro.codigo', 'PROIBIDO');
    }

    #[Test]
    public function so_o_dono_convida_alguem_para_a_equipe(): void
    {
        Mail::fake();
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);

        $this->convidar($equipe, ['papel' => 'equipe', 'email' => 'colega@x.com'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_USUARIO_NAO_PERMITIDA');

        $dono = $this->criarUsuario(PapelEnum::DONO, $equipe->conta);
        $this->convidar($dono, ['papel' => 'equipe', 'email' => 'colega@x.com'])
            ->assertCreated()
            ->assertJsonPath('payload.tipo', 'escritorio');
    }

    #[Test]
    public function nao_e_possivel_convidar_dono_nem_email_existente(): void
    {
        Mail::fake();
        $dono = $this->criarUsuario(PapelEnum::DONO);

        $this->convidar($dono, ['papel' => 'dono'])->assertStatus(422)->assertJsonPath('erro.codigo', 'ERRO_VALIDACAO');
        $this->convidar($dono, ['email' => $dono->email])->assertStatus(422)->assertJsonPath('erro.codigo', 'EMAIL_EM_USO');
    }

    #[Test]
    public function reenviar_convite_so_para_pendente(): void
    {
        Mail::fake();
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $this->convidar($equipe)->assertCreated();
        $convidado = User::query()->where('email', 'joao@x.com')->withoutGlobalScope('conta')->firstOrFail();

        $this->postJson($this->urlConta($equipe->conta, "/usuarios/{$convidado->id}/reenviar-convite"))->assertOk();
        Mail::assertQueued(ConviteUsuarioMail::class, 2);

        $this->postJson($this->urlConta($equipe->conta, "/usuarios/{$equipe->id}/reenviar-convite"))
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_USUARIO_NAO_PERMITIDA');
    }
}
