<?php

declare(strict_types=1);

namespace Tests\Feature\Empresa;

use App\Enums\Permissao\PapelEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class AtividadeTextoTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    private function atividade(array $extra = []): array
    {
        return array_merge([
            'codigoTributacaoNacional' => '01.04.01',
            'itemListaServico' => '1.04',
            'cnae' => '6201-5/01',
            'descricao' => 'Elaboração de programas de computadores',
        ], $extra);
    }

    #[Test]
    public function primeira_atividade_vira_padrao_e_codigos_sao_normalizados(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $empresa = $this->criarEmpresa($equipe);
        Sanctum::actingAs($equipe);

        $this->postJson($this->urlEmpresa($empresa, '/atividades'), $this->atividade(['itemListaServico' => '01.04']))
            ->assertCreated()
            ->assertJsonPath('payload.padrao', true)
            ->assertJsonPath('payload.codigoTributacaoNacional', '010401')
            ->assertJsonPath('payload.itemListaServico', '01.04')
            ->assertJsonPath('payload.cnae', '6201501');

        $this->postJson($this->urlEmpresa($empresa, '/atividades'), $this->atividade(['codigoTributacaoNacional' => '170101', 'itemListaServico' => '17.01', 'descricao' => 'Consultoria']))
            ->assertCreated()
            ->assertJsonPath('payload.padrao', false);
    }

    #[Test]
    public function trocar_e_remover_a_padrao_mantem_sempre_uma(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $empresa = $this->criarEmpresa($dono);
        Sanctum::actingAs($dono);
        $a = $this->postJson($this->urlEmpresa($empresa, '/atividades'), $this->atividade())->json('payload.id');
        $b = $this->postJson($this->urlEmpresa($empresa, '/atividades'), $this->atividade(['descricao' => 'Outra']))->json('payload.id');

        $this->postJson($this->urlEmpresa($empresa, "/atividades/{$b}/padrao"))->assertOk()->assertJsonPath('payload.padrao', true);
        $this->assertSame([$b], $empresa->atividades()->where('padrao', true)->pluck('id')->all());

        $this->deleteJson($this->urlEmpresa($empresa, "/atividades/{$b}"))->assertOk();
        $this->assertSame([$a], $empresa->atividades()->where('padrao', true)->pluck('id')->all());
    }

    #[Test]
    public function valida_codigos_e_isola_atividade_de_outra_empresa(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $empresa = $this->criarEmpresa($dono);
        $outra = $this->criarEmpresa($dono);
        Sanctum::actingAs($dono);

        // O item da LC 116 sai do código (Etapa 4B): só o código é conferido.
        $this->postJson($this->urlEmpresa($empresa, '/atividades'), $this->atividade(['codigoTributacaoNacional' => '123', 'itemListaServico' => 'abc']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['codigoTributacaoNacional'], 'erro.detalhes');

        $daOutra = $this->postJson($this->urlEmpresa($outra, '/atividades'), $this->atividade())->json('payload.id');
        $this->putJson($this->urlEmpresa($empresa, "/atividades/{$daOutra}"), $this->atividade())->assertNotFound();
        $this->deleteJson($this->urlEmpresa($empresa, "/atividades/{$daOutra}"))->assertNotFound();
    }

    #[Test]
    public function cliente_ve_atividades_mas_so_o_escritorio_altera(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $empresa = $this->criarEmpresa($dono, cliente: $cliente);
        Sanctum::actingAs($cliente);

        $this->getJson($this->urlEmpresa($empresa, '/atividades'))->assertOk();
        $this->postJson($this->urlEmpresa($empresa, '/atividades'), $this->atividade())->assertForbidden();
    }

    #[Test]
    public function cliente_cria_textos_da_propria_empresa_e_nao_de_outra(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $dele = $this->criarEmpresa($dono, cliente: $cliente);
        $deOutro = $this->criarEmpresa($dono);
        Sanctum::actingAs($cliente);

        $id = $this->postJson($this->urlEmpresa($dele, '/textos'), ['titulo' => 'Mensal', 'texto' => 'Serviços de {mes}/{ano}.'])
            ->assertCreated()
            ->json('payload.id');
        $this->getJson($this->urlEmpresa($dele, '/textos'))
            ->assertOk()
            ->assertJsonCount(1, 'payload')
            ->assertJsonPath('variaveis', ['{mes}', '{ano}', '{mes_anterior}', '{competencia}']);
        $this->putJson($this->urlEmpresa($dele, "/textos/{$id}"), ['titulo' => 'Mensal 2', 'texto' => 'Outro'])->assertOk()->assertJsonPath('payload.titulo', 'Mensal 2');

        $this->postJson($this->urlEmpresa($deOutro, '/textos'), ['titulo' => 'X', 'texto' => 'Y'])->assertNotFound();

        $this->deleteJson($this->urlEmpresa($dele, "/textos/{$id}"))->assertOk();
        $this->getJson($this->urlEmpresa($dele, '/textos'))->assertJsonCount(0, 'payload');
    }
}
