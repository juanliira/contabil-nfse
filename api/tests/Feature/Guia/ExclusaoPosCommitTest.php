<?php

declare(strict_types=1);

namespace Tests\Feature\Guia;

use App\Enums\Permissao\PapelEnum;
use App\Models\Empresa;
use App\Models\Guia;
use App\Models\User;
use App\Services\Guia\GuiaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ComCommitsReais;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\Support\DiscoComFalhas;
use Tests\TestCase;

/**
 * Exclusão de arquivo com commit de verdade (sem a transação externa do
 * RefreshDatabase, que seguraria o callback pós-commit até o rollback da suíte).
 */
class ExclusaoPosCommitTest extends TestCase
{
    use ComCommitsReais, CriaContas, CriaEmpresas;

    private DiscoComFalhas $disco;

    private User $dono;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disco = DiscoComFalhas::no('s3');
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
        $this->empresa = $this->criarEmpresa($this->dono);
    }

    private function guiaEnviada(): Guia
    {
        $this->actingAs($this->dono)->post($this->urlEmpresa($this->empresa, '/guias'), [
            'tipo' => 'das', 'competencia' => '2026-10', 'vencimento' => now()->addDays(10)->toDateString(), 'valor' => '360.00',
            'arquivo' => UploadedFile::fake()->createWithContent('das.pdf', "%PDF-1.4\n%%EOF\n"),
        ], ['Accept' => 'application/json'])->assertCreated();

        return Guia::query()->withoutGlobalScopes()->sole();
    }

    #[Test]
    public function o_objeto_so_sai_do_bucket_depois_do_commit(): void
    {
        $guia = $this->guiaEnviada();
        $this->assertSame(0, DB::transactionLevel(), 'Sem transação externa: o commit é real.');

        $this->deleteJson($this->urlEmpresa($this->empresa, "/guias/{$guia->id}"))->assertOk();

        $this->assertSame([0], $this->disco->niveisNaExclusao, 'A exclusão rodou fora de qualquer transação, já com o commit feito.');
        $this->disco->assertMissing($guia->arquivo_caminho);
        $this->assertSame(0, DB::table('arquivos_a_apagar')->count());
    }

    #[Test]
    public function rollback_por_fora_mantem_o_registro_o_objeto_e_nenhuma_pendencia(): void
    {
        $guia = $this->guiaEnviada();

        try {
            DB::transaction(function () use ($guia): void {
                app(GuiaService::class)->excluir($this->empresa, $guia->id);
                throw new \RuntimeException('falha depois da exclusão, na mesma transação');
            });
        } catch (\RuntimeException) {
        }

        $this->assertSame(0, $this->disco->exclusoesTentadas, 'Rollback: o callback pós-commit não roda.');
        $this->assertNotNull(Guia::query()->withoutGlobalScopes()->find($guia->id));
        $this->disco->assertExists($guia->arquivo_caminho);
        $this->assertSame(0, DB::table('arquivos_a_apagar')->count());
    }

    #[Test]
    public function bucket_fora_depois_do_commit_deixa_a_pendencia_gravada_para_outra_conexao(): void
    {
        $guia = $this->guiaEnviada();
        $this->disco->exclusaoFalha = true;

        $this->deleteJson($this->urlEmpresa($this->empresa, "/guias/{$guia->id}"))->assertOk();

        // Outra sessão do PostgreSQL enxerga: a pendência foi de fato gravada, não está numa transação aberta.
        $outra = $this->outraConexao();
        $this->assertSame(1, (int) $outra->query("SELECT tentativas FROM arquivos_a_apagar WHERE motivo = 'exclusao'")->fetchColumn());
        $this->assertSame(0, (int) $outra->query('SELECT count(*) FROM guias')->fetchColumn());
        $this->disco->assertExists($guia->arquivo_caminho);
    }
}
