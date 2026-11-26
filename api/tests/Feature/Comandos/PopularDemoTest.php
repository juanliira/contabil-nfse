<?php

declare(strict_types=1);

namespace Tests\Feature\Comandos;

use App\Enums\Nota\StatusNotaEnum;
use App\Enums\Permissao\PapelEnum;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Models\Guia;
use App\Models\NotaFiscal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class PopularDemoTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $dono = $this->criarUsuario(PapelEnum::DONO, atributos: ['email' => 'dono@demo.local']);
        $dono->conta->forceFill(['demo' => true])->save();
        $this->empresa = $this->criarEmpresa($dono, ['cnpj' => '11222333000181']);
        Atividade::query()->create([
            'conta_id' => $this->empresa->conta_id, 'empresa_id' => $this->empresa->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Desenvolvimento de software', 'padrao' => true,
        ]);
    }

    #[Test]
    public function popula_a_empresa_demo_com_certificado_seis_meses_de_notas_e_guias_uma_vez_so(): void
    {
        $this->app['env'] = 'local';

        $this->artisan('demo:popular')->assertSuccessful();

        $this->assertTrue($this->empresa->certificadoAtivo()->exists());
        $notas = NotaFiscal::query()->withoutGlobalScopes()->where('empresa_id', $this->empresa->id);
        $this->assertSame(29, (clone $notas)->where('status', StatusNotaEnum::AUTORIZADA)->count());
        $this->assertSame(6, (clone $notas)->selectRaw("count(distinct to_char(competencia, 'YYYY-MM')) as meses")->value('meses'));
        $this->assertFalse((clone $notas)->where('competencia', '>', now()->toDateString())->exists(), 'Nenhuma competência futura.');
        $guias = Guia::query()->withoutGlobalScopes()->where('empresa_id', $this->empresa->id);
        $this->assertSame(4, (clone $guias)->count());
        $this->assertSame(2, (clone $guias)->whereNotNull('paga_em')->count());

        // Rodar de novo não duplica nada.
        $this->artisan('demo:popular')->expectsOutputToContain('já tem notas')->assertSuccessful();
        $this->assertSame(29, (clone $notas)->count());
    }

    #[Test]
    public function fora_do_ambiente_local_nao_faz_nada(): void
    {
        $this->artisan('demo:popular')->assertFailed();

        $this->assertSame(0, NotaFiscal::query()->withoutGlobalScopes()->count());
    }
}
