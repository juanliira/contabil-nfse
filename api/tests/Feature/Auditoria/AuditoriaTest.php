<?php

declare(strict_types=1);

namespace Tests\Feature\Auditoria;

use App\Enums\Permissao\PapelEnum;
use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class AuditoriaTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    private User $dono;

    protected function setUp(): void
    {
        parent::setUp();
        // O owen-it não audita no console por padrão, e os testes rodam no console.
        config(['audit.console' => true]);
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
    }

    private function listar(array $filtros = [], ?User $quem = null)
    {
        $quem ??= $this->dono;
        Sanctum::actingAs($quem);

        return $this->getJson($this->urlConta($quem->conta, '/auditoria').($filtros ? '?'.http_build_query($filtros) : ''));
    }

    #[Test]
    public function registra_alteracao_do_escritorio_com_autor_e_valores_legiveis(): void
    {
        Sanctum::actingAs($this->dono);
        $this->patchJson($this->urlConta($this->dono->conta).'?marcador=privado', [
            'nome' => 'Nova Contabilidade', 'cnpj' => '11.222.333/0001-81', 'email' => 'privado@example.test',
        ])->assertOk();

        $audit = Auditoria::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
        $this->assertSame($this->dono->conta_id, $audit->conta_id);
        $this->assertArrayNotHasKey('email', $audit->new_values);
        $this->assertArrayNotHasKey('email', $audit->old_values);
        $this->assertStringNotContainsString('marcador', $audit->url);

        $resposta = $this->listar(['tipo' => 'conta', 'acao' => 'updated'])->assertOk();
        $resposta->assertJsonCount(1, 'payload')
            ->assertJsonPath('payload.0.acaoRotulo', 'Alterou')
            ->assertJsonPath('payload.0.tipoRotulo', 'Escritório')
            ->assertJsonPath('payload.0.registroDescricao', 'Nova Contabilidade')
            ->assertJsonPath('payload.0.usuario.nome', $this->dono->name);

        $alteracoes = collect($resposta->json('payload.0.alteracoes'))->keyBy('campo');
        $this->assertSame('Nova Contabilidade', $alteracoes['nome']['para']);
        $this->assertSame('11222333000181', $alteracoes['cnpj']['para']);
    }

    #[Test]
    public function troca_de_papel_entra_no_log(): void
    {
        $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta, ['name' => 'Diego']);

        // O papel definido na criação também é registrado.
        $this->listar(['acao' => 'papel_alterado'])
            ->assertOk()
            ->assertJsonPath('payload.0.acaoRotulo', 'Trocou o papel')
            ->assertJsonPath('payload.0.registroDescricao', 'Diego')
            ->assertJsonPath('payload.0.alteracoes.0.para', PapelEnum::CLIENTE->rotulo());
    }

    #[Test]
    public function ativar_duas_etapas_entra_no_log_sem_o_segredo(): void
    {
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->actingAs($cliente)->withSession(['reautenticado_em' => now()->getTimestamp()]);
        $segredo = (string) $this->postJson('/api/user/duas-etapas/iniciar')->json('payload.segredo');
        $this->postJson('/api/user/duas-etapas/confirmar', ['codigo' => app(Google2FA::class)->getCurrentOtp($segredo)])->assertOk();

        $this->listar(['acao' => 'duas_etapas_ativada'])
            ->assertOk()
            ->assertJsonCount(1, 'payload')
            ->assertJsonPath('payload.0.alteracoes', []);

        $tudo = Auditoria::query()->withoutGlobalScopes()->get()->toJson();
        $this->assertStringNotContainsString($segredo, $tudo);
        $this->assertStringNotContainsString('totp_segredo', $tudo);
    }

    #[Test]
    public function so_o_dono_ve_e_cada_conta_ve_so_o_seu(): void
    {
        $outro = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($outro);
        $this->patchJson($this->urlConta($outro->conta), ['nome' => 'Da outra conta'])->assertOk();

        $this->listar()->assertOk()->assertJsonMissing(['registroDescricao' => 'Da outra conta']);
        $this->listar(quem: $this->criarUsuario(PapelEnum::EQUIPE, $this->dono->conta))->assertForbidden();
        $this->listar(quem: $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta))->assertForbidden();

        // Trocar a conta na URL não abre o log de outra conta.
        Sanctum::actingAs($this->dono);
        $this->getJson($this->urlConta($outro->conta, '/auditoria'))->assertForbidden();
    }

    #[Test]
    public function valida_os_filtros(): void
    {
        $this->listar(['tipo' => 'senha'])->assertUnprocessable();
        $this->listar(['de' => '2027-02-01', 'ate' => '2027-01-01'])->assertUnprocessable();
    }
}
