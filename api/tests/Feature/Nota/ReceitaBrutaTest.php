<?php

declare(strict_types=1);

namespace Tests\Feature\Nota;

use App\Enums\Permissao\PapelEnum;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Services\Nota\ReceitaBrutaService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class ReceitaBrutaTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    private Empresa $empresa;

    private int $numero = 1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->empresa = $this->criarEmpresa($this->criarUsuario(PapelEnum::DONO), ['receita_inicial_12m' => '120000.00']);
    }

    private function nota(string $competencia, string $valor, string $status = 'autorizada'): void
    {
        $n = $this->numero++;
        NotaFiscal::query()->withoutGlobalScopes()->create([
            'conta_id' => $this->empresa->conta_id, 'empresa_id' => $this->empresa->id, 'referencia' => "r{$n}",
            'status' => $status, 'ambiente' => 'producao_restrita', 'serie_dps' => '1', 'numero_dps' => $n, 'id_dps' => "DPS{$n}",
            'competencia' => $competencia, 'valor_servico' => $valor, 'descricao' => 'x', 'aliquota_efetiva' => '6', 'imposto_estimado' => '0',
            'dados_fiscais' => [], 'chave_acesso' => $status === 'rejeitada' ? null : str_pad((string) $n, 50, '0'),
        ]);
    }

    private function rbt12(string $competencia): string
    {
        return app(ReceitaBrutaService::class)->dozeMeses($this->empresa, CarbonImmutable::parse($competencia));
    }

    #[Test]
    public function sem_nota_vale_a_receita_inicial_inteira(): void
    {
        $this->assertSame('120000.00', $this->rbt12('2026-11-15'));
    }

    #[Test]
    public function receita_inicial_cobre_so_os_meses_antes_do_primeiro_mes_no_sistema(): void
    {
        // Começou a emitir em set/2026. Para nov/2026 a janela é nov/2025 a out/2026:
        // 10 meses sem sistema (nov a ago) = 10/12 de 120.000 = 100.000, mais as notas de set e out.
        $this->nota('2026-09-10', '5000.00');
        $this->nota('2026-10-10', '7000.00');
        $this->nota('2026-10-20', '999.00', 'rejeitada');
        // A competência do próprio mês não entra.
        $this->nota('2026-11-05', '3000.00');

        $this->assertSame('112000.00', $this->rbt12('2026-11-15'));
    }

    #[Test]
    public function nota_substituida_ou_cancelada_nao_conta_duas_vezes(): void
    {
        $this->empresa->update(['receita_inicial_12m' => '0.00']);
        $this->nota('2026-10-10', '1000.00', 'substituida');
        $this->nota('2026-10-10', '1100.00');
        $this->nota('2026-10-12', '500.00', 'cancelada');

        $this->assertSame('1100.00', $this->rbt12('2026-11-15'));
    }

    #[Test]
    public function depois_de_doze_meses_so_as_notas_contam(): void
    {
        $this->nota('2025-01-10', '1000.00');
        $this->nota('2026-03-10', '2500.00');

        // Janela de dez/2026: dez/2025 a nov/2026. A nota de 2025-01 está fora; a receita inicial já não conta.
        $this->assertSame('2500.00', $this->rbt12('2026-12-01'));
    }
}
