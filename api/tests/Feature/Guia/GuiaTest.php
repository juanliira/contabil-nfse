<?php

declare(strict_types=1);

namespace Tests\Feature\Guia;

use App\Enums\Permissao\PapelEnum;
use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Guia;
use App\Models\User;
use App\Repositories\Guia\Contracts\GuiaRepositoryInterface;
use App\Repositories\Guia\GuiaRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\Support\DiscoComFalhas;
use Tests\TestCase;

class GuiaTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    /** Linha de arrecadação pública (exemplo Febraban, módulo 10) com os DVs de bloco certos. */
    private const string LINHA_VALIDA = '836200000005667800481000180975657313001589636081';

    private User $dono;

    private User $cliente;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        config(['audit.console' => true]);
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
        $this->cliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->empresa = $this->criarEmpresa($this->dono, cliente: $this->cliente);
    }

    private function pdf(string $nome = 'das.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
    }

    /** @param  array<string, mixed>  $extra */
    private function subir(array $extra = [])
    {
        $this->actingAs($this->dono);

        return $this->post($this->urlEmpresa($this->empresa, '/guias'), [
            'tipo' => 'das',
            'competencia' => '2026-10',
            'vencimento' => now()->addDays(10)->toDateString(),
            'valor' => '360.00',
            'codigoBarras' => '83620000000-5 66780048100-0 18097565731-3 00158963608-1',
            'arquivo' => $this->pdf(),
            ...$extra,
        ], ['Accept' => 'application/json']);
    }

    private function urlGuias(): string
    {
        return "/api/conta/{$this->dono->conta->external_id}/guias";
    }

    #[Test]
    public function escritorio_sobe_e_o_cliente_ve_a_guia_a_vencer(): void
    {
        $this->subir()->assertCreated()
            ->assertJsonPath('payload.situacao', 'a_vencer')
            ->assertJsonPath('payload.codigoBarras', self::LINHA_VALIDA)
            ->assertJsonPath('payload.codigoConfere', true)
            ->assertJsonPath('payload.valor', '360.00')
            ->assertJsonPath('payload.competencia', '2026-10');

        $guia = Guia::query()->withoutGlobalScopes()->sole();
        Storage::disk('s3')->assertExists($guia->arquivo_caminho);
        $this->assertStringStartsWith("contas/{$this->empresa->conta_id}/empresas/{$this->empresa->id}/guias/", $guia->arquivo_caminho);
        $this->assertStringNotContainsString('das', basename($guia->arquivo_caminho, '.pdf'));

        $this->actingAs($this->cliente)->getJson($this->urlGuias())
            ->assertOk()->assertJsonCount(1, 'payload')->assertJsonMissingPath('payload.0.arquivoCaminho');
    }

    #[Test]
    public function atividades_recentes_respeitam_o_recorte_do_cliente(): void
    {
        $this->subir()->assertCreated();
        $empresaSemVinculo = $this->criarEmpresa($this->dono, ['cnpj' => '11444777000161']);

        $this->travel(1)->minutes();
        foreach ([$empresaSemVinculo, $this->empresa] as $empresa) {
            $this->post($this->urlEmpresa($empresa, '/documentos'), [
                'nome' => 'Documento de teste',
                'categoria' => 'outros',
                'arquivo' => $this->pdf(),
            ], ['Accept' => 'application/json'])->assertCreated();
        }

        $url = "/api/conta/{$this->dono->conta->external_id}/painel/atividades-recentes";
        $this->getJson($url)->assertOk()->assertJsonCount(3, 'payload');

        $this->actingAs($this->cliente)->getJson($url)
            ->assertOk()->assertJsonCount(2, 'payload')
            ->assertJsonPath('payload.0.tipo', 'documento')
            ->assertJsonPath('payload.0.empresaId', $this->empresa->id)
            ->assertJsonPath('payload.1.tipo', 'guia');
        $this->getJson($url.'?empresaId='.$empresaSemVinculo->id)
            ->assertOk()->assertJsonCount(0, 'payload');
    }

    #[Test]
    public function situacao_e_derivada_pela_data(): void
    {
        $this->subir(['vencimento' => now()->subDay()->toDateString()])->assertCreated()->assertJsonPath('payload.situacao', 'atrasada');
        $this->subir(['vencimento' => now()->toDateString()])->assertCreated()->assertJsonPath('payload.situacao', 'a_vencer');

        $this->actingAs($this->cliente)->getJson($this->urlGuias().'?situacao=atrasada')->assertJsonCount(1, 'payload');
        $this->getJson($this->urlGuias().'?situacao=a_vencer')->assertJsonCount(1, 'payload');
    }

    #[Test]
    public function cliente_marca_como_paga_e_desfaz_com_auditoria(): void
    {
        $id = $this->subir()->json('payload.id');
        $url = $this->urlEmpresa($this->empresa, "/guias/{$id}/paga");
        $this->actingAs($this->cliente);

        $this->postJson($url, ['pagaEm' => now()->addDay()->toDateString()])->assertStatus(422);
        $this->postJson($url)->assertOk()->assertJsonPath('payload.situacao', 'paga')->assertJsonPath('payload.pagaEm', now()->toDateString());
        $this->deleteJson($url)->assertOk()->assertJsonPath('payload.situacao', 'a_vencer');

        $this->assertSame(2, Auditoria::query()->withoutGlobalScopes()->where('auditable_type', (new Guia)->getMorphClass())->where('event', 'updated')->count());
    }

    #[Test]
    public function so_o_escritorio_sobe_e_exclui(): void
    {
        $id = $this->subir()->json('payload.id');
        $this->actingAs($this->cliente);

        $this->post($this->urlEmpresa($this->empresa, '/guias'), ['tipo' => 'das'], ['Accept' => 'application/json'])->assertForbidden();
        $this->deleteJson($this->urlEmpresa($this->empresa, "/guias/{$id}"))->assertForbidden();

        $caminho = Guia::query()->withoutGlobalScopes()->sole()->arquivo_caminho;
        $this->actingAs($this->dono)->deleteJson($this->urlEmpresa($this->empresa, "/guias/{$id}"))->assertOk();
        Storage::disk('s3')->assertMissing($caminho);
    }

    #[Test]
    public function pdf_baixa_autenticado_e_recorte_do_cliente(): void
    {
        $id = $this->subir()->json('payload.id');

        $resposta = $this->actingAs($this->cliente)->get($this->urlEmpresa($this->empresa, "/guias/{$id}/arquivo"))->assertOk();
        $this->assertStringStartsWith('%PDF-', $resposta->getContent());
        $this->assertStringContainsString('no-store', (string) $resposta->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $resposta->headers->get('X-Content-Type-Options'));
        $this->assertSame('attachment; filename="das-2026-10.pdf"', $resposta->headers->get('Content-Disposition'));

        $outro = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->actingAs($outro)->get($this->urlEmpresa($this->empresa, "/guias/{$id}/arquivo"))->assertNotFound();
        $this->getJson($this->urlGuias())->assertJsonCount(0, 'payload');
        $this->postJson($this->urlEmpresa($this->empresa, "/guias/{$id}/paga"))->assertNotFound();
    }

    #[Test]
    public function arquivo_que_nao_e_pdf_de_verdade_e_recusado(): void
    {
        $falso = UploadedFile::fake()->createWithContent('das.pdf', 'isto não é um PDF, só tem o nome');

        // O arquivo falso de teste diz o tipo pela extensão; quem barra é a segunda conferência (%PDF- no conteúdo).
        $this->subir(['arquivo' => $falso])->assertStatus(422)->assertJsonPath('erro.codigo', 'ARQUIVO_INVALIDO');
        $this->assertSame(0, Guia::query()->withoutGlobalScopes()->count());
    }

    #[Test]
    public function codigo_de_barras_formato_obrigatorio_dv_so_avisa(): void
    {
        $this->subir(['codigoBarras' => '123'])->assertStatus(422)->assertJsonValidationErrors('codigoBarras', 'erro.detalhes');

        // DV de bloco errado: aceita e avisa (A16), não bloqueia uma guia que pode ser verdadeira.
        $errada = substr_replace(self::LINHA_VALIDA, '9', 5, 1);
        $this->subir(['codigoBarras' => $errada])->assertCreated()->assertJsonPath('payload.codigoConfere', false);

        // Boleto (47) não tem DV de bloco de arrecadação para conferir.
        $this->subir(['codigoBarras' => str_repeat('1', 47)])->assertCreated()->assertJsonPath('payload.codigoConfere', null);
        $this->subir(['codigoBarras' => null])->assertCreated()->assertJsonPath('payload.codigoBarras', null);
    }

    #[Test]
    public function codigo_de_barras_que_nao_e_texto_da_422_e_nao_500(): void
    {
        $this->subir(['codigoBarras' => ['836200000005']])->assertStatus(422)->assertJsonValidationErrors('codigoBarras', 'erro.detalhes');
        $this->subir(['codigoBarras' => 836200000005])->assertStatus(422);
        $this->assertSame(0, Guia::query()->withoutGlobalScopes()->count());
    }

    #[Test]
    public function bucket_que_recusa_a_gravacao_nao_cria_a_guia_e_deixa_a_intencao_registrada(): void
    {
        $disco = DiscoComFalhas::no('s3');
        $disco->gravacaoFalha = true;

        $this->subir()->assertStatus(503)->assertJsonPath('erro.codigo', 'ARMAZENAMENTO_INDISPONIVEL');

        $this->assertSame(0, Guia::query()->withoutGlobalScopes()->count());
        // Intenção gravada antes do put(): se algo tiver chegado ao bucket, o comando limpa.
        $this->assertSame('envio', DB::table('arquivos_a_apagar')->value('motivo'));
    }

    #[Test]
    public function banco_e_limpeza_imediata_falhando_no_envio_o_objeto_e_apagado_depois_do_prazo(): void
    {
        $disco = DiscoComFalhas::no('s3');
        $disco->exclusaoFalha = true;
        // O banco recusa a guia depois que o PDF já está no bucket.
        $this->app->bind(GuiaRepositoryInterface::class, fn () => new class extends GuiaRepository
        {
            public function criar(array $dados): Guia
            {
                throw new \RuntimeException('banco fora');
            }
        });

        $this->subir()->assertStatus(500);
        $caminho = DB::table('arquivos_a_apagar')->value('caminho');
        $disco->assertExists($caminho);

        // Bucket de volta, mas antes do prazo de envio: ainda não é lixo.
        $disco->exclusaoFalha = false;
        $this->artisan('arquivos:apagar-pendentes')->assertSuccessful();
        $disco->assertExists($caminho);

        $this->travel(61)->minutes();
        $this->artisan('arquivos:apagar-pendentes')->assertSuccessful();
        $disco->assertMissing($caminho);
        $this->assertSame(0, DB::table('arquivos_a_apagar')->count());
    }

    #[Test]
    public function intencao_de_envio_com_guia_registrada_nunca_apaga_o_pdf(): void
    {
        $id = $this->subir()->assertCreated()->json('payload.id');
        $caminho = Guia::query()->withoutGlobalScopes()->findOrFail($id)->arquivo_caminho;
        // Simula um confirmar() perdido: a intenção ficou, mas a guia existe.
        DB::table('arquivos_a_apagar')->insert(['conta_id' => $this->empresa->conta_id, 'caminho' => $caminho, 'motivo' => 'envio',
            'apagar_a_partir_de' => now()->subHour(), 'proxima_tentativa_em' => now()->subHour(), 'created_at' => now(), 'updated_at' => now()]);

        $this->artisan('arquivos:apagar-pendentes')->assertSuccessful();

        Storage::disk('s3')->assertExists($caminho);
        $this->assertSame(0, DB::table('arquivos_a_apagar')->count());
    }

    #[Test]
    public function exclusao_com_bucket_fora_registra_a_pendencia_e_a_nova_tentativa_limpa(): void
    {
        $disco = DiscoComFalhas::no('s3');
        $id = $this->subir()->assertCreated()->json('payload.id');
        $caminho = Guia::query()->withoutGlobalScopes()->findOrFail($id)->arquivo_caminho;
        $disco->exclusaoFalha = true;

        $this->deleteJson($this->urlEmpresa($this->empresa, "/guias/{$id}"))->assertOk();

        $this->assertNull(Guia::query()->withoutGlobalScopes()->find($id));
        $disco->assertExists($caminho);
        $pendencia = DB::table('arquivos_a_apagar')->where('caminho', $caminho)->sole();
        $this->assertSame('exclusao', $pendencia->motivo);
        $this->assertSame(1, $pendencia->tentativas);

        $disco->exclusaoFalha = false;
        $this->travel(6)->minutes();
        $this->artisan('arquivos:apagar-pendentes')->assertSuccessful();
        $disco->assertMissing($caminho);
        $this->assertSame(0, DB::table('arquivos_a_apagar')->count());
    }

    #[Test]
    public function falhas_repetidas_espacam_as_tentativas_e_a_pendencia_fica_visivel(): void
    {
        $disco = DiscoComFalhas::no('s3');
        $id = $this->subir()->assertCreated()->json('payload.id');
        $disco->exclusaoFalha = true;
        $this->deleteJson($this->urlEmpresa($this->empresa, "/guias/{$id}"))->assertOk();

        $esperas = [];
        for ($i = 0; $i < 6; $i++) {
            $antes = $disco->exclusoesTentadas;
            // Antes da próxima tentativa vencer, o comando não insiste.
            $this->artisan('arquivos:apagar-pendentes');
            $this->assertSame($antes, $disco->exclusoesTentadas);

            // A aplicação grava a hora local sem fuso (a sessão do banco está em UTC): lê do mesmo jeito.
            $proxima = Carbon::createFromFormat('Y-m-d H:i:s', substr((string) DB::table('arquivos_a_apagar')->value('proxima_tentativa_em'), 0, 19));
            $esperas[] = (int) round(now()->diffInMinutes($proxima));
            $this->travelTo($proxima->addSecond());
            $this->artisan('arquivos:apagar-pendentes');
            $this->assertSame($antes + 1, $disco->exclusoesTentadas);
        }

        $this->assertSame([5, 10, 20, 40, 80, 160], $esperas);
        $this->artisan('arquivos:apagar-pendentes --listar')->expectsOutputToContain('ou mais falhas')->assertSuccessful();
        $this->assertSame(7, DB::table('arquivos_a_apagar')->value('tentativas'));
    }

    #[Test]
    public function objeto_ja_ausente_conta_como_exclusao_concluida(): void
    {
        $id = $this->subir()->assertCreated()->json('payload.id');
        $caminho = Guia::query()->withoutGlobalScopes()->findOrFail($id)->arquivo_caminho;
        Storage::disk('s3')->delete($caminho);

        $this->deleteJson($this->urlEmpresa($this->empresa, "/guias/{$id}"))->assertOk();

        $this->assertSame(0, DB::table('arquivos_a_apagar')->count());
    }
}
