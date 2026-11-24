<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Permissao\PapelEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

/** Interruptor `seguranca.duas_etapas_ativa` desligado (SEGURANCA_DUAS_ETAPAS=false, só local). */
class DuasEtapasSuspensasTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // phpunit.xml liga o interruptor: o padrão de todos os outros testes é com duas etapas.
        $this->assertTrue(config('seguranca.duas_etapas_ativa'));
        config(['seguranca.duas_etapas_ativa' => false]);
    }

    #[Test]
    public function quem_tem_duas_etapas_entra_so_com_a_senha_e_a_chave_fica_guardada(): void
    {
        $equipe = User::factory()->comPapel(PapelEnum::EQUIPE)->comDuasEtapas()->create(['email' => 'equipe@x.com']);

        $this->postJson('/api/login', ['email' => 'equipe@x.com', 'senha' => 'password'])
            ->assertOk()
            ->assertJsonPath('payload.id', $equipe->id)
            ->assertJsonPath('payload.duasEtapas.ativa', true)
            ->assertJsonPath('payload.duasEtapas.suspensa', true);

        $this->assertAuthenticatedAs($equipe);
        $this->assertNotNull($equipe->refresh()->totp_confirmado_em);
    }

    #[Test]
    public function escritorio_sem_duas_etapas_acessa_a_conta(): void
    {
        $dono = User::factory()->comPapel(PapelEnum::DONO)->create(['email' => 'dono@x.com']);
        $this->postJson('/api/login', ['email' => 'dono@x.com', 'senha' => 'password'])->assertOk();

        $this->getJson('/api/user')->assertJsonPath('payload.duasEtapas.obrigatoria', false);
        $this->getJson($this->urlConta($dono->conta))->assertOk();
    }

    #[Test]
    public function reautenticacao_pede_so_a_senha(): void
    {
        $this->actingAs(User::factory()->comPapel(PapelEnum::EQUIPE)->comDuasEtapas()->create());

        $this->postJson('/api/user/reautenticar', ['senha' => 'errada'])->assertStatus(422);
        $this->postJson('/api/user/reautenticar', ['senha' => 'password'])->assertOk();
    }
}
