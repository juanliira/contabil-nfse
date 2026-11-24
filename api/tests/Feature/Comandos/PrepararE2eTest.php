<?php

declare(strict_types=1);

namespace Tests\Feature\Comandos;

use App\Enums\Permissao\PapelEnum;
use App\Models\Certificado;
use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    #[Test]
    public function fora_do_ambiente_local_nao_faz_nada(): void
    {
        $this->artisan('e2e:preparar')->assertFailed();
    }
}
