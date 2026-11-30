<?php

declare(strict_types=1);

namespace Tests\Feature\Nota;

use App\Enums\Permissao\PapelEnum;
use App\Exceptions\Nota\DanfseIndisponivelException;
use App\Integrations\Danfse\GeradorDanfseFalso;
use App\Integrations\Danfse\GeradorDanfseInterface;
use App\Jobs\Nota\EnviarNotaPorEmailJob;
use App\Jobs\Nota\GerarDanfseJob;
use App\Mail\NotaAutorizadaMail;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Nota\DocumentosNotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaCertificados;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class DocumentosNotaTest extends TestCase
{
    use CriaCertificados, CriaContas, CriaEmpresas, RefreshDatabase;

    private User $cliente;

    private Empresa $empresa;

    private GeradorDanfseFalso $gerador;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        Mail::fake();
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $this->cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $this->empresa = $this->criarEmpresa($dono, ['cnpj' => '11222333000181', 'emails_padrao' => ['copia@prestador.invalid']], cliente: $this->cliente);
        Atividade::query()->create([
            'conta_id' => $this->empresa->conta_id, 'empresa_id' => $this->empresa->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Software', 'padrao' => true,
        ]);
        app(CertificadoServiceInterface::class)->enviar($dono, $this->empresa, $this->arquivoPfx($this->gerarPfx('11222333000181', 's')), 's');
        $this->gerador = $this->app->make(GeradorDanfseInterface::class);
        $this->actingAs($this->cliente);
    }

    private function emitir(?string $emailTomador = 'financeiro@tomador.invalid'): NotaFiscal
    {
        $this->postJson($this->urlEmpresa($this->empresa, '/notas'), [
            'referencia' => (string) Str::uuid(),
            'tomador' => ['documento' => '11444777000161', 'nome' => 'CLIENTE EXEMPLO S.A.', 'email' => $emailTomador],
            'valor' => '1500.00',
            'descricao' => 'Serviço',
        ])->assertCreated();

        return NotaFiscal::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    #[Test]
    public function autorizada_gera_o_pdf_e_manda_pdf_e_xml_ao_tomador_uma_vez(): void
    {
        $nota = $this->emitir();

        $this->assertNotNull($nota->pdf_caminho);
        Storage::disk('s3')->assertExists($nota->pdf_caminho);
        $this->assertNotNull($nota->email_enviado_em);

        Mail::assertSent(NotaAutorizadaMail::class, function (NotaAutorizadaMail $m) {
            return $m->hasTo('financeiro@tomador.invalid')
                && $m->hasBcc('copia@prestador.invalid')
                && !$m->hasTo('copia@prestador.invalid')
                && count($m->attachments()) === 2;
        });

        // Job repetido (nova tentativa da fila) não manda outra vez.
        EnviarNotaPorEmailJob::dispatchSync($nota->id);
        Mail::assertSentCount(1);
    }

    #[Test]
    public function email_usa_as_copias_da_emissao_mesmo_se_o_cadastro_mudou(): void
    {
        Queue::fake([EnviarNotaPorEmailJob::class]);
        $nota = $this->emitir();
        $this->empresa->update(['emails_padrao' => ['novo@prestador.invalid']]);

        $this->app->call([new EnviarNotaPorEmailJob($nota->id), 'handle']);

        Mail::assertSent(NotaAutorizadaMail::class, fn (NotaAutorizadaMail $mail) => $mail->hasBcc('copia@prestador.invalid')
            && !$mail->hasBcc('novo@prestador.invalid'));
    }

    #[Test]
    public function falha_de_entrega_fica_incerta_e_o_job_nao_repete(): void
    {
        Queue::fake([EnviarNotaPorEmailJob::class]);
        $nota = $this->emitir();
        Mail::shouldReceive('to')->once()->with('financeiro@tomador.invalid')->andThrow(new \RuntimeException('Falha simulada de transporte'));

        $job = new EnviarNotaPorEmailJob($nota->id);
        $this->app->call([$job, 'handle']);
        $this->app->call([$job, 'handle']);

        $this->assertNotNull($nota->refresh()->email_envio_iniciado_em);
        $this->assertNull($nota->email_enviado_em);
        $this->getJson($this->urlEmpresa($this->empresa, "/notas/{$nota->id}"))
            ->assertOk()->assertJsonPath('payload.emailEnvioIncerto', true);
    }

    #[Test]
    public function sem_email_do_tomador_vai_so_para_as_copias_da_empresa(): void
    {
        $this->emitir(null);

        Mail::assertSent(NotaAutorizadaMail::class, fn (NotaAutorizadaMail $m) => $m->hasTo('copia@prestador.invalid'));
    }

    #[Test]
    public function pdf_baixa_autenticado_e_sem_cache(): void
    {
        $nota = $this->emitir();

        $resposta = $this->get($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/pdf"))->assertOk();

        $this->assertStringStartsWith('%PDF', $resposta->getContent());
        $this->assertSame('application/pdf', $resposta->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $resposta->headers->get('Cache-Control'));

        $outro = $this->criarUsuario(PapelEnum::CLIENTE, $this->cliente->conta);
        $this->actingAs($outro)->get($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/pdf"))->assertNotFound();
    }

    #[Test]
    public function gerador_fora_do_ar_nao_desfaz_a_autorizacao_e_o_pdf_sai_depois(): void
    {
        Queue::fake([GerarDanfseJob::class]);
        $nota = $this->emitir();
        $this->assertSame('autorizada', $nota->status->value);
        $this->assertNull($nota->pdf_caminho);

        $this->gerador->foraDoAr = true;
        try {
            app()->call([new GerarDanfseJob($nota->id), 'handle']);
            $this->fail('Deveria falhar para a fila tentar de novo.');
        } catch (DanfseIndisponivelException) {
        }
        $this->get($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/pdf"))->assertStatus(503)->assertJsonPath('erro.codigo', 'DANFSE_INDISPONIVEL');

        // Voltou: o download gera na hora e guarda.
        $this->gerador->foraDoAr = false;
        $this->get($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/pdf"))->assertOk();
        $this->assertNotNull($nota->refresh()->pdf_caminho);
    }

    #[Test]
    public function sem_pdf_depois_de_todas_as_tentativas_o_tomador_recebe_o_xml(): void
    {
        Queue::fake([GerarDanfseJob::class, EnviarNotaPorEmailJob::class]);
        $nota = $this->emitir();

        (new GerarDanfseJob($nota->id))->failed();

        Queue::assertPushed(EnviarNotaPorEmailJob::class, fn ($j) => $j->notaId === $nota->id);
    }

    #[Test]
    public function pdf_da_cancelada_sai_com_a_tarja(): void
    {
        $nota = $this->emitir();
        NotaFiscal::query()->withoutGlobalScopes()->whereKey($nota->id)->update(['status' => 'cancelada']);

        app(DocumentosNotaService::class)->gerarPdf($nota->refresh());

        $this->assertSame(['0', '2'], array_map(fn ($s) => $s->value, $this->gerador->geradas));
        $this->assertStringContainsString('-cancelada.pdf', (string) $nota->refresh()->pdf_caminho);
    }
}
