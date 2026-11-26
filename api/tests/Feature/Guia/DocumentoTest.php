<?php

declare(strict_types=1);

namespace Tests\Feature\Guia;

use App\Enums\Permissao\PapelEnum;
use App\Models\Documento;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class DocumentoTest extends TestCase
{
    use CriaContas, CriaEmpresas, RefreshDatabase;

    private User $dono;

    private User $cliente;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
        $this->cliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->empresa = $this->criarEmpresa($this->dono, cliente: $this->cliente);
    }

    /** @param  array<string, mixed>  $extra */
    private function subir(array $extra = [])
    {
        $this->actingAs($this->dono);

        return $this->post($this->urlEmpresa($this->empresa, '/documentos'), [
            'categoria' => 'pro_labore',
            'nome' => 'Recibo de pró-labore de outubro',
            'competencia' => '2026-10',
            'arquivo' => UploadedFile::fake()->createWithContent('recibo.pdf', "%PDF-1.4\n%%EOF\n"),
            ...$extra,
        ], ['Accept' => 'application/json']);
    }

    #[Test]
    public function escritorio_sobe_e_cliente_ve_e_baixa(): void
    {
        $id = $this->subir()->assertCreated()->assertJsonPath('payload.competencia', '2026-10')->json('payload.id');
        $this->subir(['categoria' => 'cartao_cnpj', 'nome' => 'Cartão CNPJ', 'competencia' => null,
            'arquivo' => UploadedFile::fake()->image('cartao.png', 20, 20)])->assertCreated()->assertJsonPath('payload.tipoArquivo', 'image/png');

        $this->actingAs($this->cliente)->getJson($this->urlEmpresa($this->empresa, '/documentos'))->assertOk()->assertJsonCount(2, 'payload');
        $this->getJson($this->urlEmpresa($this->empresa, '/documentos?categoria=pro_labore'))->assertJsonCount(1, 'payload');

        $resposta = $this->get($this->urlEmpresa($this->empresa, "/documentos/{$id}/arquivo"))->assertOk();
        $this->assertStringContainsString('no-store', (string) $resposta->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $resposta->headers->get('X-Content-Type-Options'));
        // Download, nunca aberto no portal; o nome não leva o nome que a pessoa digitou.
        $this->assertSame('attachment; filename="pro_labore-2026-10-'.$id.'.pdf"', $resposta->headers->get('Content-Disposition'));
    }

    #[Test]
    public function pro_labore_exige_competencia_e_arquivo_valido(): void
    {
        $this->subir(['competencia' => null])->assertStatus(422)->assertJsonValidationErrors('competencia', 'erro.detalhes');
        $this->subir(['arquivo' => UploadedFile::fake()->createWithContent('recibo.pdf', 'não é PDF')])->assertStatus(422);
        $this->subir(['arquivo' => UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>')])->assertStatus(422);
        $this->assertSame(0, Documento::query()->withoutGlobalScopes()->count());
    }

    #[Test]
    public function so_o_escritorio_sobe_e_exclui_e_o_recorte_vale(): void
    {
        $id = $this->subir()->json('payload.id');
        $this->actingAs($this->cliente);
        $this->post($this->urlEmpresa($this->empresa, '/documentos'), [], ['Accept' => 'application/json'])->assertForbidden();
        $this->deleteJson($this->urlEmpresa($this->empresa, "/documentos/{$id}"))->assertForbidden();

        $outro = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->actingAs($outro)->getJson($this->urlEmpresa($this->empresa, '/documentos'))->assertNotFound();

        $caminho = Documento::query()->withoutGlobalScopes()->sole()->arquivo_caminho;
        $this->actingAs($this->dono)->deleteJson($this->urlEmpresa($this->empresa, "/documentos/{$id}"))->assertOk();
        Storage::disk('s3')->assertMissing($caminho);
    }
}
