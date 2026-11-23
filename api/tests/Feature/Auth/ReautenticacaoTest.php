<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Permissao\PapelEnum;
use App\Models\RegistroAcesso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class ReautenticacaoTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    #[Test]
    public function com_duas_etapas_exige_senha_e_codigo(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $this->actingAs($equipe);

        $this->postJson('/api/user/reautenticar', ['senha' => 'password'])
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'REAUTENTICACAO_INVALIDA');
        $this->postJson('/api/user/reautenticar', ['senha' => 'errada', 'codigo' => $this->codigoAtual($equipe)])
            ->assertStatus(422);

        $this->postJson('/api/user/reautenticar', ['senha' => 'password', 'codigo' => $this->codigoAtual($equipe)])
            ->assertOk()
            ->assertJsonPath('payload.validoPorMinutos', 5);

        $this->assertSame(
            ['reautenticacao_falha', 'reautenticacao_falha', 'reautenticacao'],
            RegistroAcesso::query()->orderBy('id')->pluck('evento')->all(),
        );
    }

    #[Test]
    public function reautenticacao_vale_por_cinco_minutos(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE);
        $this->actingAs($cliente);

        $this->postJson('/api/user/reautenticar', ['senha' => 'password'])->assertOk();
        $this->postJson('/api/user/duas-etapas/iniciar')->assertOk();

        $this->travel(6)->minutes();

        $this->postJson('/api/user/duas-etapas/iniciar')
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'REAUTENTICACAO_NECESSARIA');
    }
}
