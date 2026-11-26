<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Permissao\PapelEnum;
use App\Mail\RedefinirSenhaMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class RedefinicaoSenhaTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    #[Test]
    public function nao_revela_se_o_email_existe(): void
    {
        Mail::fake();

        $mensagem = $this->postJson('/api/auth/solicitar-redefinicao-senha', ['email' => 'ninguem@x.com'])
            ->assertOk()
            ->json('mensagem');

        $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'existe@x.com']);
        $mensagem2 = $this->postJson('/api/auth/solicitar-redefinicao-senha', ['email' => 'existe@x.com'])
            ->assertOk()
            ->json('mensagem');

        $this->assertSame($mensagem, $mensagem2);
        Mail::assertQueued(RedefinirSenhaMail::class, 1);
    }

    #[Test]
    public function redefine_senha_com_token_valido(): void
    {
        Mail::fake();
        $usuario = $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'r@x.com']);
        $usuario->createToken('antigo');
        // Sessões abertas em dois aparelhos (por exemplo, de quem pegou a senha antiga) e a de outra pessoa.
        $outro = $this->criarUsuario(PapelEnum::CLIENTE);
        foreach ([[$usuario->id, 'a1'], [$usuario->id, 'a2'], [$outro->id, 'b1']] as [$dono, $id]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $dono, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => time()]);
        }
        $this->postJson('/api/auth/solicitar-redefinicao-senha', ['email' => 'r@x.com'])->assertOk();

        $token = null;
        Mail::assertQueued(RedefinirSenhaMail::class, function (RedefinirSenhaMail $m) use (&$token) {
            $token = $m->token;

            return true;
        });

        $this->postJson('/api/auth/redefinir-senha', [
            'token' => $token,
            'novaSenha' => 'novaSenha123',
            'novaSenha_confirmation' => 'novaSenha123',
        ])->assertOk();

        $this->assertTrue(Hash::check('novaSenha123', $usuario->refresh()->password));
        $this->assertSame(0, $usuario->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $usuario->id)->count(), 'Sessões antigas caem');
        $this->assertSame(1, DB::table('sessions')->where('user_id', $outro->id)->count(), 'A sessão de outra pessoa fica');

        $this->postJson('/api/auth/redefinir-senha', [
            'token' => $token,
            'novaSenha' => 'outra12345',
            'novaSenha_confirmation' => 'outra12345',
        ])->assertStatus(422)->assertJsonPath('erro.codigo', 'TOKEN_REDEFINICAO_SENHA_INVALIDO');
    }

    /** Pede o link por e-mail e devolve os tokens enviados, na ordem. */
    private function pedirLink(string $email): string
    {
        $this->postJson('/api/auth/solicitar-redefinicao-senha', ['email' => $email])->assertOk();
        $tokens = [];
        Mail::assertQueued(RedefinirSenhaMail::class, function (RedefinirSenhaMail $m) use (&$tokens) {
            $tokens[] = $m->token;

            return true;
        });

        return end($tokens);
    }

    private function redefinir(string $token, string $senha)
    {
        return $this->postJson('/api/auth/redefinir-senha', ['token' => $token, 'novaSenha' => $senha, 'novaSenha_confirmation' => $senha]);
    }

    #[Test]
    public function segundo_uso_do_link_e_recusado_mesmo_sem_o_cache(): void
    {
        Mail::fake();
        $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'c@x.com']);
        $token = $this->pedirLink('c@x.com');
        $this->redefinir($token, 'novaSenha123')->assertOk();

        // Perder a lista de bloqueio do cache (Redis reiniciado) não reabre o link: o consumo está no banco.
        Cache::flush();

        $this->redefinir($token, 'outra12345')->assertStatus(422)->assertJsonPath('erro.codigo', 'TOKEN_REDEFINICAO_SENHA_INVALIDO');
    }

    #[Test]
    public function trocar_a_senha_invalida_os_links_pedidos_antes(): void
    {
        Mail::fake();
        $usuario = $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'v@x.com']);
        $antigo = $this->pedirLink('v@x.com');
        $novo = $this->pedirLink('v@x.com');

        $this->redefinir($novo, 'novaSenha123')->assertOk();
        $this->assertSame(1, $usuario->fresh()->versao_senha);

        // Pedido antes da troca e ainda dentro da validade: recusado pela versão.
        $this->redefinir($antigo, 'outra12345')->assertStatus(422)->assertJsonPath('erro.codigo', 'TOKEN_REDEFINICAO_SENHA_INVALIDO');
        $this->assertTrue(Hash::check('novaSenha123', $usuario->fresh()->password));
    }
}
