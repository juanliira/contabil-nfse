<?php

declare(strict_types=1);

namespace Tests\Feature\Comandos;

use App\Enums\Permissao\PapelEnum;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Models\Certificado;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\Guia;
use App\Models\NotaFiscal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class PrepararE2eTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    private function certificado(Empresa $empresa): Certificado
    {
        Storage::disk('s3')->put("cert-{$empresa->id}", 'cifrado');

        return Certificado::query()->create([
            'conta_id' => $empresa->conta_id,
            'empresa_id' => $empresa->id,
            'arquivo_caminho' => "cert-{$empresa->id}",
            'senha_cifrada' => 'x',
            'chave_dados_cifrada' => 'x',
            'cnpj_titular' => $empresa->cnpj,
            'titular' => 'T',
            'numero_serie' => '1',
            'valido_de' => now(),
            'valido_ate' => now()->addYear(),
        ]);
    }

    #[Test]
    public function limpa_so_o_que_a_suite_usa_e_nunca_empresa_cadastrada_a_mao(): void
    {
        Storage::fake('s3');
        $this->app['env'] = 'local';
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $dono->conta->forceFill(['demo' => true])->save();

        $daSuite = $this->criarEmpresa($dono, ['cnpj' => '11222333000181']);
        $cadastradaAMao = $this->criarEmpresa($dono, ['razao_social' => 'EMPRESA REAL LTDA']);
        $e2e = $this->criarEmpresa($dono, ['razao_social' => 'E2E TESTE LTDA']);
        $this->certificado($daSuite);
        $real = $this->certificado($cadastradaAMao);

        $this->artisan('e2e:preparar')->assertSuccessful();

        $this->assertSame(0, Certificado::query()->withoutGlobalScopes()->where('empresa_id', $daSuite->id)->count());
        $this->assertTrue(Certificado::query()->withoutGlobalScopes()->whereKey($real->id)->exists());
        Storage::disk('s3')->assertExists("cert-{$cadastradaAMao->id}");
        $this->assertFalse(Empresa::query()->withoutGlobalScopes()->whereKey($e2e->id)->exists());
        $this->assertTrue(Empresa::query()->withoutGlobalScopes()->whereKey($cadastradaAMao->id)->exists());
    }

    private function nota(Empresa $empresa, int $numero): NotaFiscal
    {
        $nota = NotaFiscal::query()->withoutGlobalScopes()->create([
            'conta_id' => $empresa->conta_id, 'empresa_id' => $empresa->id, 'referencia' => "r{$numero}", 'status' => 'processando',
            'ambiente' => 'producao_restrita', 'serie_dps' => '1', 'numero_dps' => $numero, 'id_dps' => "DPS{$numero}", 'competencia' => now()->toDateString(),
            'valor_servico' => '10.00', 'descricao' => 'x', 'aliquota_efetiva' => '6', 'imposto_estimado' => '0.60', 'dados_fiscais' => [],
        ]);
        Storage::disk('s3')->put("contas/{$empresa->conta_id}/empresas/{$empresa->id}/notas/{$nota->id}/nfse.xml", '<NFSe/>');

        return $nota;
    }

    #[Test]
    public function limpa_as_notas_da_suite_e_nunca_as_de_empresa_cadastrada_a_mao(): void
    {
        Storage::fake('s3');
        $this->app['env'] = 'local';
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $dono->conta->forceFill(['demo' => true])->save();
        $daSuite = $this->criarEmpresa($dono, ['cnpj' => '11222333000181']);
        $e2e = $this->criarEmpresa($dono, ['razao_social' => 'E2E COM NOTA LTDA']);
        $cadastradaAMao = $this->criarEmpresa($dono, ['razao_social' => 'EMPRESA REAL LTDA']);
        $daSuiteNota = $this->nota($daSuite, 1);
        $this->nota($e2e, 1);
        $real = $this->nota($cadastradaAMao, 1);

        $this->artisan('e2e:preparar')->assertSuccessful();

        $this->assertFalse(NotaFiscal::query()->withoutGlobalScopes()->whereKey($daSuiteNota->id)->exists());
        Storage::disk('s3')->assertMissing("contas/{$daSuite->conta_id}/empresas/{$daSuite->id}/notas/{$daSuiteNota->id}/nfse.xml");
        // Empresa "E2E" com nota também sai (a FK de nota não deixaria sem limpar antes).
        $this->assertFalse(Empresa::query()->withoutGlobalScopes()->whereKey($e2e->id)->exists());
        $this->assertTrue(NotaFiscal::query()->withoutGlobalScopes()->whereKey($real->id)->exists());
        Storage::disk('s3')->assertExists("contas/{$cadastradaAMao->conta_id}/empresas/{$cadastradaAMao->id}/notas/{$real->id}/nfse.xml");
    }

    #[Test]
    public function limpa_guias_e_documentos_da_suite_e_nunca_os_de_empresa_cadastrada_a_mao(): void
    {
        Storage::fake('s3');
        $this->app['env'] = 'local';
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $dono->conta->forceFill(['demo' => true])->save();
        $daSuite = $this->criarEmpresa($dono, ['cnpj' => '11222333000181']);
        $real = $this->criarEmpresa($dono, ['razao_social' => 'EMPRESA REAL LTDA']);
        $guia = fn (Empresa $e) => Guia::query()->withoutGlobalScopes()->create(['conta_id' => $e->conta_id, 'empresa_id' => $e->id, 'tipo' => 'das', 'competencia' => '2026-10-01', 'vencimento' => '2026-11-20', 'valor' => '10.00', 'arquivo_caminho' => "g-{$e->id}.pdf"]);
        $doc = fn (Empresa $e) => Documento::query()->withoutGlobalScopes()->create(['conta_id' => $e->conta_id, 'empresa_id' => $e->id, 'categoria' => 'outros', 'nome' => 'x', 'arquivo_caminho' => "d-{$e->id}.pdf", 'tipo_arquivo' => 'application/pdf', 'tamanho' => 1]);
        foreach ([$daSuite, $real] as $e) {
            Storage::disk('s3')->put("g-{$e->id}.pdf", '%PDF');
            Storage::disk('s3')->put("d-{$e->id}.pdf", '%PDF');
            $guia($e);
            $doc($e);
        }

        $this->artisan('e2e:preparar')->assertSuccessful();

        $this->assertSame(0, Guia::query()->withoutGlobalScopes()->where('empresa_id', $daSuite->id)->count());
        $this->assertSame(0, Documento::query()->withoutGlobalScopes()->where('empresa_id', $daSuite->id)->count());
        Storage::disk('s3')->assertMissing("g-{$daSuite->id}.pdf");
        $this->assertSame(1, Guia::query()->withoutGlobalScopes()->where('empresa_id', $real->id)->count());
        Storage::disk('s3')->assertExists("d-{$real->id}.pdf");
    }

    #[Test]
    public function recusa_rodar_com_o_emissor_real_e_nao_apaga_nada(): void
    {
        $this->app['env'] = 'local';
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $dono->conta->forceFill(['demo' => true])->save();
        // Empresa "E2E": a limpeza normal a apagaria.
        $daSuite = $this->criarEmpresa($dono, ['razao_social' => 'E2E RECUSA LTDA']);
        $this->app->instance(EmissorNfseInterface::class, \Mockery::mock(EmissorNfseInterface::class));

        $this->artisan('e2e:preparar')->expectsOutputToContain('emissor de NFS-e não é o simulado')->assertFailed();

        $this->assertModelExists($daSuite);
    }

    #[Test]
    public function zera_os_codigos_errados_do_dono_demo_e_so_dele(): void
    {
        $this->app['env'] = 'local';
        $dono = $this->criarUsuario(PapelEnum::DONO, atributos: ['email' => 'dono@demo.local']);
        $dono->conta->forceFill(['demo' => true])->save();
        $outro = $this->criarUsuario(PapelEnum::DONO);
        foreach ([$dono, $outro] as $u) {
            for ($i = 0; $i < 10; $i++) {
                RateLimiter::hit("duas-etapas:{$u->id}", 900);
            }
        }

        $this->artisan('e2e:preparar')->assertSuccessful();

        $this->assertFalse(RateLimiter::tooManyAttempts("duas-etapas:{$dono->id}", 10));
        $this->assertTrue(RateLimiter::tooManyAttempts("duas-etapas:{$outro->id}", 10));
    }

    #[Test]
    public function fora_do_ambiente_local_nao_faz_nada(): void
    {
        $this->artisan('e2e:preparar')->assertFailed();
    }
}
