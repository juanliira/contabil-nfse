<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Permissao\PermissoesEnum;
use App\Mail\VerificacaoEmailMail;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CadastroContaTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $extra = []): array
    {
        return array_merge([
            'nomeConta' => 'Horizonte Contabilidade',
            'cnpj' => '11.222.333/0001-81',
            'nome' => 'Maria Souza',
            'email' => 'Maria@Horizonte.example',
            'telefone' => '(83) 99999-0000',
            'senha' => 'senhaForte123',
            'senha_confirmation' => 'senhaForte123',
            'aceiteTermos' => true,
        ], $extra);
    }

    #[Test]
    public function cria_escritorio_com_dono_e_todas_as_permissoes(): void
    {
        Mail::fake();

        $resposta = $this->postJson('/api/auth/register', $this->payload());

        $resposta->assertCreated()
            ->assertJsonPath('sucesso', true)
            ->assertJsonPath('payload.email', 'maria@horizonte.example')
            ->assertJsonPath('payload.tipo', 'escritorio')
            ->assertJsonPath('payload.conta.nome', 'Horizonte Contabilidade')
            ->assertJsonPath('payload.conta.papel', 'dono')
            // Entra logado, mas ainda precisa ativar as duas etapas para usar a conta.
            ->assertJsonPath('payload.duasEtapas.obrigatoria', true)
            ->assertJsonPath('payload.duasEtapas.ativa', false);

        $this->assertEqualsCanonicalizing(
            PermissoesEnum::valores(),
            $resposta->json('payload.conta.permissoes'),
        );

        $usuario = User::query()->withoutGlobalScope('conta')->where('email', 'maria@horizonte.example')->firstOrFail();
        $this->assertSame('83999990000', $usuario->telefone);
        $this->assertSame('11222333000181', Conta::query()->sole()->cnpj);
        Mail::assertQueued(VerificacaoEmailMail::class, fn ($mail) => $mail->hasTo('maria@horizonte.example'));
    }

    #[Test]
    public function recusa_email_ja_cadastrado(): void
    {
        Mail::fake();
        $this->postJson('/api/auth/register', $this->payload())->assertCreated();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/auth/register', $this->payload(['nomeConta' => 'Outra']))
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'EMAIL_EM_USO');

        // A transação desfez a segunda conta.
        $this->assertSame(1, Conta::query()->count());
    }

    #[Test]
    public function valida_campos_obrigatorios_em_portugues(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'ERRO_VALIDACAO')
            ->assertJsonPath('erro.detalhes.email.0', 'O campo e-mail é obrigatório.');
    }

    #[Test]
    public function verifica_email_pelo_token_e_nao_aceita_reuso(): void
    {
        Mail::fake();
        $this->postJson('/api/auth/register', $this->payload())->assertCreated();

        $token = null;
        Mail::assertQueued(VerificacaoEmailMail::class, function (VerificacaoEmailMail $mail) use (&$token) {
            $token = $mail->token;

            return true;
        });

        $this->postJson('/api/auth/verificar-email', ['token' => $token])->assertOk();
        $this->assertNotNull(User::query()->withoutGlobalScope('conta')->first()->email_verified_at);

        $this->postJson('/api/auth/verificar-email', ['token' => $token])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'TOKEN_VERIFICACAO_INVALIDO');
    }
}
