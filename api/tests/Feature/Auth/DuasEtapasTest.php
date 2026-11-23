<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Permissao\PapelEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class DuasEtapasTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    /** Entra pela tela de login (a sessão fica marcada como reautenticada). */
    private function entrar(User $usuario): void
    {
        $this->postJson('/api/login', ['email' => $usuario->email, 'senha' => 'password'])->assertOk();
    }

    #[Test]
    public function escritorio_sem_duas_etapas_entra_mas_nao_acessa_a_conta_ate_configurar(): void
    {
        $dono = User::factory()->comPapel(PapelEnum::DONO)->create(['email' => 'dono@x.com']);
        $this->entrar($dono);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('payload.duasEtapas.ativa', false)
            ->assertJsonPath('payload.duasEtapas.obrigatoria', true);
        $this->getJson($this->urlConta($dono->conta))
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'DUAS_ETAPAS_OBRIGATORIA');

        $inicio = $this->postJson('/api/user/duas-etapas/iniciar')->assertOk();
        $segredo = (string) $inicio->json('payload.segredo');
        $this->assertStringStartsWith('otpauth://totp/', (string) $inicio->json('payload.uri'));
        $this->assertStringContainsString('secret='.$segredo, (string) $inicio->json('payload.uri'));

        $this->postJson('/api/user/duas-etapas/confirmar', ['codigo' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'CODIGO_DUAS_ETAPAS_INVALIDO');

        $codigos = $this->postJson('/api/user/duas-etapas/confirmar', ['codigo' => app(Google2FA::class)->getCurrentOtp($segredo)])
            ->assertOk()
            ->assertJsonPath('payload.usuario.duasEtapas.ativa', true)
            ->json('payload.codigosRecuperacao');

        $this->assertCount(8, $codigos);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{5}-[A-Z0-9]{5}$/', $codigos[0]);
        $this->getJson($this->urlConta($dono->conta))->assertOk();
    }

    #[Test]
    public function segredo_fica_cifrado_e_codigos_de_recuperacao_so_como_hmac(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE);
        $this->entrar($cliente);

        $segredo = (string) $this->postJson('/api/user/duas-etapas/iniciar')->json('payload.segredo');
        $codigos = $this->postJson('/api/user/duas-etapas/confirmar', ['codigo' => app(Google2FA::class)->getCurrentOtp($segredo)])
            ->json('payload.codigosRecuperacao');

        $linha = (array) \DB::table('users')->where('id', $cliente->id)->first();
        $this->assertStringNotContainsString($segredo, (string) $linha['totp_segredo']);
        foreach ($codigos as $codigo) {
            $this->assertStringNotContainsString($codigo, (string) $linha['codigos_recuperacao']);
        }

        // Nem o /user nem a lista de usuários devolvem segredo ou códigos.
        $this->assertStringNotContainsString($segredo, $this->getJson('/api/user')->getContent());
    }

    #[Test]
    public function o_mesmo_codigo_nao_serve_duas_vezes(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, atributos: ['email' => 'equipe@x.com']);
        $codigo = $this->codigoAtual($equipe);

        $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])->assertOk();
        $this->postJson('/api/login/duas-etapas', ['codigo' => $codigo])->assertOk();

        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])->assertOk();
        $this->postJson('/api/login/duas-etapas', ['codigo' => $codigo])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'CODIGO_DUAS_ETAPAS_INVALIDO');
    }

    #[Test]
    public function codigo_de_recuperacao_entra_uma_vez_so(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'cli@x.com']);
        $this->entrar($cliente);
        $segredo = (string) $this->postJson('/api/user/duas-etapas/iniciar')->json('payload.segredo');
        $codigos = $this->postJson('/api/user/duas-etapas/confirmar', ['codigo' => app(Google2FA::class)->getCurrentOtp($segredo)])
            ->json('payload.codigosRecuperacao');
        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();

        // Minúsculas e sem hífen também valem.
        $digitado = strtolower(str_replace('-', '', $codigos[0]));
        $this->postJson('/api/login', ['email' => 'cli@x.com', 'senha' => 'password'])->assertOk();
        $this->postJson('/api/login/duas-etapas', ['codigo' => $digitado])
            ->assertOk()
            ->assertJsonPath('payload.duasEtapas.codigosRecuperacaoRestantes', 7);
        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/login', ['email' => 'cli@x.com', 'senha' => 'password'])->assertOk();
        $this->postJson('/api/login/duas-etapas', ['codigo' => $codigos[0]])->assertStatus(422);
    }

    #[Test]
    public function escritorio_nao_desativa_e_cliente_desativa_com_reautenticacao(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $this->actingAs($equipe)->withSession(['reautenticado_em' => now()->getTimestamp()]);
        $this->deleteJson('/api/user/duas-etapas')
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_DUAS_ETAPAS_NAO_PERMITIDA');

        $cliente = User::factory()->comPapel(PapelEnum::CLIENTE)->comDuasEtapas()->create();
        $this->actingAs($cliente)->withSession(['reautenticado_em' => now()->subMinutes(10)->getTimestamp()]);
        $this->deleteJson('/api/user/duas-etapas')
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'REAUTENTICACAO_NECESSARIA');

        $this->withSession(['reautenticado_em' => now()->getTimestamp()]);
        $this->deleteJson('/api/user/duas-etapas')->assertOk()->assertJsonPath('payload.duasEtapas.ativa', false);
        $this->assertNull($cliente->refresh()->totp_segredo);
    }

    #[Test]
    public function nao_reinicia_configuracao_com_duas_etapas_ja_ativa(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $this->actingAs($equipe)->withSession(['reautenticado_em' => now()->getTimestamp()]);

        // Trocaria o segredo e derrubaria o autenticador sem a pessoa perceber.
        $this->postJson('/api/user/duas-etapas/iniciar')
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'OPERACAO_DUAS_ETAPAS_NAO_PERMITIDA');
    }

    #[Test]
    public function novos_codigos_invalidam_os_anteriores(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'cli@x.com']);
        $this->entrar($cliente);
        $segredo = (string) $this->postJson('/api/user/duas-etapas/iniciar')->json('payload.segredo');
        $antigos = $this->postJson('/api/user/duas-etapas/confirmar', ['codigo' => app(Google2FA::class)->getCurrentOtp($segredo)])
            ->json('payload.codigosRecuperacao');

        $novos = $this->postJson('/api/user/duas-etapas/codigos-recuperacao')->assertOk()->json('payload.codigosRecuperacao');
        $this->assertEmpty(array_intersect($antigos, $novos));

        $this->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/login', ['email' => 'cli@x.com', 'senha' => 'password'])->assertOk();
        $this->postJson('/api/login/duas-etapas', ['codigo' => $antigos[0]])->assertStatus(422);
        $this->postJson('/api/login/duas-etapas', ['codigo' => $novos[0]])->assertOk();
    }
}
