<?php

declare(strict_types=1);

namespace Tests\Feature\Conta;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use App\Models\Conta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

/** Escritório criado pelo operador (escritorio:criar): dono ativo, sem e-mail, senha digitada. */
class CriarEscritorioTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    private const string SENHA = 'senha-do-contador-123';

    private const array OPCOES = [
        '--escritorio' => 'Escritório Parceiro',
        '--nome' => 'Contador Parceiro',
        '--email' => ' Admin@Parceiro.test ',
        '--cnpj' => '11.222.333/0001-81',
    ];

    private function criar(array $opcoes = [], string $senha = self::SENHA, ?string $repeticao = null)
    {
        return $this->artisan('escritorio:criar', [...self::OPCOES, ...$opcoes])
            ->expectsQuestion('Senha do dono (mínimo de 12 caracteres)', $senha)
            ->expectsQuestion('Repita a senha', $repeticao ?? $senha);
    }

    private function dono(): ?User
    {
        return User::query()->withoutGlobalScope('conta')->where('email', 'admin@parceiro.test')->first();
    }

    #[Test]
    public function cria_escritorio_com_dono_ativo_verificado_e_sem_enviar_email(): void
    {
        Mail::fake();

        $this->criar()->expectsOutputToContain('Escritório criado')->assertSuccessful();

        $dono = $this->dono();
        $this->assertSame(StatusUsuarioEnum::ATIVO, $dono->status);
        $this->assertTrue(Hash::check(self::SENHA, $dono->password));
        $this->assertNotNull($dono->email_verified_at);
        $this->assertNull($dono->aceitou_termos_em, 'O aceite é do dono, não de quem roda o comando.');
        $this->assertTrue($dono->hasRole(PapelEnum::DONO->value));
        $this->assertSame('11222333000181', Conta::query()->findOrFail($dono->conta_id)->cnpj);
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    #[Test]
    public function o_dono_entra_com_a_senha_e_cai_na_configuracao_das_duas_etapas(): void
    {
        $this->criar()->assertSuccessful();

        $this->postJson('/api/login', ['email' => 'admin@parceiro.test', 'senha' => self::SENHA])->assertOk();
        $this->getJson('/api/user')->assertOk()->assertJsonPath('payload.email', 'admin@parceiro.test');
        $this->getJson($this->urlConta($this->dono()->conta, '/empresas'))->assertForbidden()
            ->assertJsonPath('erro.codigo', 'DUAS_ETAPAS_OBRIGATORIA');
    }

    #[Test]
    public function recusa_senha_curta_ou_diferente_email_em_uso_e_dados_invalidos(): void
    {
        $existente = $this->criarUsuario(PapelEnum::DONO);
        $contas = Conta::query()->count();

        $this->criar([], 'curta')->assertFailed();
        $this->criar([], self::SENHA, self::SENHA.'x')->assertFailed();
        $this->criar(['--email' => $existente->email])->assertFailed();
        $this->artisan('escritorio:criar', [...self::OPCOES, '--cnpj' => '11.222.333/0001-82'])->assertFailed();
        $this->artisan('escritorio:criar', ['--nome' => 'Sem escritório', '--email' => 'x@parceiro.test'])->assertFailed();

        $this->assertSame($contas, Conta::query()->count());
        $this->assertNull($this->dono());
    }

    #[Test]
    public function sem_terminal_interativo_recusa_antes_de_pedir_senha(): void
    {
        $this->artisan('escritorio:criar', [...self::OPCOES, '--no-interaction' => true])
            ->expectsOutputToContain('terminal interativo')
            ->assertFailed();
        $this->assertNull($this->dono());
    }
}
