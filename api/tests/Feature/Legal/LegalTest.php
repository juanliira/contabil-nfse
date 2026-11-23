<?php

declare(strict_types=1);

namespace Tests\Feature\Legal;

use App\Enums\Permissao\PapelEnum;
use App\Models\RegistroAcesso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class LegalTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    private function cadastro(array $extra = []): array
    {
        return array_merge([
            'nomeConta' => 'Escritório Legal',
            'nome' => 'Dono Legal',
            'email' => 'dono@legal.com',
            'senha' => 'senhaForte123',
            'senha_confirmation' => 'senhaForte123',
            'aceiteTermos' => true,
        ], $extra);
    }

    #[Test]
    public function cadastro_sem_aceitar_os_termos_e_recusado(): void
    {
        Mail::fake();

        $this->postJson('/api/auth/register', $this->cadastro(['aceiteTermos' => false]))
            ->assertStatus(422)
            ->assertJsonValidationErrorFor('aceiteTermos', 'erro.detalhes');
        $this->postJson('/api/auth/register', array_diff_key($this->cadastro(), ['aceiteTermos' => 1]))->assertStatus(422);

        $this->assertSame(0, User::query()->withoutGlobalScopes()->count());
    }

    #[Test]
    public function cadastro_grava_o_aceite_com_data_e_versao_dos_textos(): void
    {
        Mail::fake();
        config(['legal.versao_termos' => '2030-01-02']);

        $this->postJson('/api/auth/register', $this->cadastro())->assertCreated();

        $dono = User::query()->withoutGlobalScopes()->where('email', 'dono@legal.com')->firstOrFail();
        $this->assertNotNull($dono->aceitou_termos_em);
        $this->assertSame('2030-01-02', $dono->versao_termos);
    }

    #[Test]
    public function login_falha_e_logout_geram_registro_de_acesso_com_ip_e_sem_senha(): void
    {
        $usuario = $this->criarUsuario(PapelEnum::CLIENTE, atributos: ['email' => 'acesso@legal.com']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->postJson('/api/login', ['email' => 'acesso@legal.com', 'senha' => 'senha-errada-123'])->assertStatus(401);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->postJson('/api/login', ['email' => 'acesso@legal.com', 'senha' => 'password'])->assertOk();
        Sanctum::actingAs($usuario);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->postJson('/api/logout')->assertOk();

        $registros = RegistroAcesso::query()->orderBy('id')->get();
        $this->assertSame(['falha', 'login'], $registros->take(2)->pluck('evento')->all());
        $this->assertSame('acesso@legal.com', $registros[0]->email_tentado);
        $this->assertSame($usuario->id, $registros[1]->user_id);
        $this->assertSame($usuario->conta_id, $registros[1]->conta_id);
        $this->assertSame('203.0.113.7', $registros[1]->ip);
        $this->assertStringNotContainsString('senha-errada-123', json_encode($registros->toArray()));
    }

    #[Test]
    public function codigo_errado_no_login_gera_registro_sem_o_codigo(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, atributos: ['email' => 'equipe@legal.com']);

        $this->postJson('/api/login', ['email' => 'equipe@legal.com', 'senha' => 'password'])->assertOk();
        $this->postJson('/api/login/duas-etapas', ['codigo' => '987654'])->assertStatus(422);
        $this->postJson('/api/login/duas-etapas', ['codigo' => $this->codigoAtual($equipe)])->assertOk();

        // Senha certa sozinha não é login: o registro de login só sai depois do código.
        $this->assertSame(['duas_etapas_falha', 'login'], RegistroAcesso::query()->orderBy('id')->pluck('evento')->all());
        $this->assertStringNotContainsString('987654', RegistroAcesso::query()->get()->toJson());
    }

    #[Test]
    public function comando_apaga_so_o_que_passou_do_prazo_de_guarda(): void
    {
        config(['legal.retencao_acessos_dias' => 190]);
        RegistroAcesso::query()->create(['evento' => 'login', 'ip' => '203.0.113.1', 'criado_em' => now()->subDays(191)]);
        RegistroAcesso::query()->create(['evento' => 'login', 'ip' => '203.0.113.2', 'criado_em' => now()->subDays(189)]);

        $this->artisan('acessos:limpar')->assertSuccessful();

        $this->assertSame(['203.0.113.2'], RegistroAcesso::query()->pluck('ip')->all());
    }

    #[Test]
    public function teto_geral_de_requisicoes_da_api_responde_429(): void
    {
        $usuario = $this->criarUsuario(PapelEnum::CLIENTE);
        config(['auth.api_requisicoes_por_minuto' => 3]);
        Sanctum::actingAs($usuario);

        foreach (range(1, 3) as $ignorado) {
            $this->getJson('/api/user')->assertOk();
        }
        $this->getJson('/api/user')->assertStatus(429);
    }
}
