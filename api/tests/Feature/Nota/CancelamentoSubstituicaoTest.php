<?php

declare(strict_types=1);

namespace Tests\Feature\Nota;

use App\Enums\Permissao\PapelEnum;
use App\Integrations\Danfse\GeradorDanfseInterface;
use App\Integrations\Nfse\EmissorNfseFalso;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Integrations\Nfse\ResultadoEvento;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Nfse\Dps\ValidadorXsd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaCertificados;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class CancelamentoSubstituicaoTest extends TestCase
{
    use CriaCertificados, CriaContas, CriaEmpresas, RefreshDatabase;

    private User $cliente;

    private Empresa $empresa;

    private EmissorNfseFalso $emissor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        Mail::fake();
        $dono = $this->criarUsuario(PapelEnum::DONO);
        $this->cliente = $this->criarUsuario(PapelEnum::CLIENTE, $dono->conta);
        $this->empresa = $this->criarEmpresa($dono, ['cnpj' => '11222333000181'], cliente: $this->cliente);
        Atividade::query()->create([
            'conta_id' => $this->empresa->conta_id, 'empresa_id' => $this->empresa->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Software', 'padrao' => true,
        ]);
        app(CertificadoServiceInterface::class)->enviar($dono, $this->empresa, $this->arquivoPfx($this->gerarPfx('11222333000181', 's')), 's');
        $this->emissor = $this->app->make(EmissorNfseInterface::class);
        $this->actingAs($this->cliente);
        // Acabou de entrar: reautenticação recente (§4.1).
        $this->withSession(['reautenticado_em' => now()->getTimestamp()]);
    }

    /** @param  array<string, mixed>  $extra */
    private function dadosNota(array $extra = []): array
    {
        return [
            'referencia' => (string) Str::uuid(),
            'tomador' => ['documento' => '11444777000161', 'nome' => 'CLIENTE EXEMPLO S.A.', 'email' => 'fin@tomador.invalid'],
            'valor' => '1500.00',
            'descricao' => 'Serviço de novembro',
            ...$extra,
        ];
    }

    private function autorizada(): NotaFiscal
    {
        $this->postJson($this->urlEmpresa($this->empresa, '/notas'), $this->dadosNota())->assertCreated();

        return NotaFiscal::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function cancelar(NotaFiscal $nota, array $corpo = ['codigoMotivo' => '1', 'motivo' => 'Valor informado errado na emissão'])
    {
        return $this->postJson($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/cancelar"), $corpo);
    }

    #[Test]
    public function cancela_na_sefin_com_pedido_valido_e_assinado(): void
    {
        $nota = $this->autorizada();

        $this->cancelar($nota)->assertOk()->assertJsonPath('payload.status', 'cancelada')->assertJsonPath('payload.cancelamento.codigoMotivo', '1');

        $nota->refresh();
        $this->assertSame($this->cliente->id, $nota->cancelada_por);
        $pedido = $this->emissor->eventos[0];
        $this->assertStringContainsString('Id="PRE'.$nota->chave_acesso.'101101"', $pedido);
        $this->assertStringContainsString('<Signature xmlns="http://www.w3.org/2000/09/xmldsig#">', $pedido);
        ValidadorXsd::paraAmbiente($nota->ambiente)->validarPedidoEvento($pedido);
        // PDF refeito com a tarja de cancelada, sem novo e-mail ao tomador.
        $this->assertSame(['0', '2'], array_map(fn ($s) => $s->value, app(GeradorDanfseInterface::class)->geradas));
        Mail::assertSentCount(1);
        $this->assertContains('cancelada', $nota->eventos()->pluck('tipo')->map->value->all());

        $dia = $nota->competencia->toDateString();
        $zip = $this->get($this->urlEmpresa($this->empresa, "/notas/zip?de={$dia}&ate={$dia}"))->assertOk()->streamedContent();
        $this->assertStringContainsString("-cancelada-{$nota->id}-evento-cancelamento.xml", $zip);
        $this->assertStringContainsString("-cancelada-{$nota->id}-eventos.json", $zip);
    }

    #[Test]
    public function recusa_da_sefin_deixa_a_nota_autorizada_e_diz_o_motivo(): void
    {
        $nota = $this->autorizada();
        $this->emissor->cenarioEvento = ResultadoEvento::REJEITADO;

        $this->cancelar($nota)->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'CANCELAMENTO_RECUSADO')
            ->assertJsonFragment(['mensagem' => 'A Sefin recusou o cancelamento: Prazo para cancelamento da NFS-e expirado. A nota continua autorizada.']);

        $this->assertSame('autorizada', $nota->refresh()->status->value);
        $this->assertContains('cancelamento_recusado', $nota->eventos()->pluck('tipo')->map->value->all());
    }

    #[Test]
    public function sem_resposta_consulta_o_evento_antes_de_responder(): void
    {
        $nota = $this->autorizada();
        $this->emissor->cenarioEvento = ResultadoEvento::INCERTO;

        // Chegou na Sefin, a resposta se perdeu: a consulta confirma e a nota fica cancelada.
        $this->cancelar($nota)->assertOk()->assertJsonPath('payload.status', 'cancelada');

        $outra = $this->autorizada();
        $this->emissor->eventoIncertoRegistra = false;
        $this->cancelar($outra)->assertStatus(503)->assertJsonPath('erro.codigo', 'SEFIN_SEM_RESPOSTA');
        $this->assertSame('autorizada', $outra->refresh()->status->value);
        $this->assertNotNull($outra->cancelamento_pendente);

        $this->travel(3)->minutes();
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $this->assertNull($outra->refresh()->cancelamento_pendente);
        $this->assertSame('autorizada', $outra->status->value);
        $this->assertCount(2, $this->emissor->eventos);
    }

    #[Test]
    public function falha_local_depois_do_post_reconcilia_sem_enviar_outro_cancelamento(): void
    {
        $nota = $this->autorizada();
        $emissor = $this->partialMock(EmissorNfseInterface::class);
        $emissor->shouldReceive('registrarEvento')->once()->andReturnUsing(function (...$args) {
            $this->emissor->registrarEvento(...$args);
            throw new \RuntimeException('Falha local após o envio.');
        });
        $emissor->shouldReceive('consultarEvento')->once()->andReturnUsing(function (...$args) {
            $evento = $this->emissor->consultarEvento(...$args);

            return new ResultadoEvento(ResultadoEvento::REGISTRADO, str_replace('emissão', 'emissÃ£o', $evento->xmlEvento));
        });

        $this->cancelar($nota)->assertStatus(500);
        $this->assertNotNull($nota->refresh()->cancelamento_pendente);
        $this->cancelar($nota)->assertConflict();
        $this->postJson($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/substituir"), $this->dadosNota([
            'codigoMotivo' => '99', 'motivo' => 'Correção do valor do serviço prestado',
        ]))->assertConflict();

        $this->travel(3)->minutes();
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $this->assertSame('cancelada', $nota->refresh()->status->value);
        $this->assertNull($nota->cancelamento_pendente);
        $this->assertSame('Valor informado errado na emissão', $nota->motivo_cancelamento);
        Storage::disk('s3')->assertExists($nota->evento_cancelamento_caminho);
        $this->assertCount(1, $this->emissor->eventos);
    }

    #[Test]
    public function so_nota_autorizada_cancela_e_pede_reautenticacao(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;
        $rejeitada = $this->autorizada();
        $this->cancelar($rejeitada)->assertStatus(422)->assertJsonPath('erro.codigo', 'TRANSICAO_INVALIDA');
        $this->assertSame([], $this->emissor->eventos);

        $this->emissor->cenario = SituacaoEmissaoEnum::AUTORIZADA;
        $nota = $this->autorizada();
        $this->withSession(['reautenticado_em' => now()->subHour()->getTimestamp()]);
        $this->cancelar($nota)->assertStatus(403)->assertJsonPath('erro.codigo', 'REAUTENTICACAO_NECESSARIA');
    }

    #[Test]
    public function justificativa_segue_o_leiaute(): void
    {
        $nota = $this->autorizada();

        $this->cancelar($nota, ['codigoMotivo' => '3', 'motivo' => 'Motivo qualquer longo'])->assertStatus(422)->assertJsonValidationErrors('codigoMotivo', 'erro.detalhes');
        $this->cancelar($nota, ['codigoMotivo' => '1', 'motivo' => 'curto'])->assertStatus(422)->assertJsonValidationErrors('motivo', 'erro.detalhes');
    }

    #[Test]
    public function substituta_autorizada_marca_a_original_como_substituida(): void
    {
        $original = $this->autorizada();

        $resposta = $this->postJson($this->urlEmpresa($this->empresa, "/notas/{$original->id}/substituir"), $this->dadosNota([
            'valor' => '1600.00', 'codigoMotivo' => '99', 'motivo' => 'Correção do valor do serviço prestado',
        ]))->assertCreated();

        $nova = NotaFiscal::query()->withoutGlobalScopes()->findOrFail($resposta->json('payload.id'));
        $this->assertSame('autorizada', $nova->status->value);
        $this->assertSame($original->id, $nova->substitui_nota_id);
        $this->assertSame('substituida', $original->refresh()->status->value);
        $this->assertStringContainsString('<subst><chSubstda>'.$original->chave_acesso.'</chSubstda><cMotivo>99</cMotivo>', end($this->emissor->enviadas));

        $evento = '<evento xmlns="http://www.sped.fazenda.gov.br/nfse"><infEvento Id="EVT'.$original->chave_acesso.'105102001">'
            .'<pedRegEvento><infPedReg><chNFSe>'.$original->chave_acesso.'</chNFSe><e105102>'
            .'<chSubstituta>'.$nova->chave_acesso.'</chSubstituta></e105102></infPedReg></pedRegEvento></infEvento></evento>';
        $emissor = $this->mock(EmissorNfseInterface::class);
        $emissor->shouldReceive('consultarEvento')->with($original->chave_acesso, '105102', $original->ambiente, \Mockery::any())->twice()->andReturn(
            new ResultadoEvento(ResultadoEvento::REGISTRADO, str_replace($nova->chave_acesso, str_repeat('9', 50), $evento)),
            new ResultadoEvento(ResultadoEvento::REGISTRADO, $evento),
        );

        $this->artisan('notas:consultar-incertas')->assertSuccessful();
        $this->assertNull($original->refresh()->evento_substituicao_caminho);
        $this->travel(15)->minutes();
        $this->artisan('notas:consultar-incertas')->assertSuccessful();
        $this->assertNull($original->refresh()->recuperar_evento_substituicao_em);
        $this->assertSame($evento, Storage::disk('s3')->get($original->evento_substituicao_caminho));

        $dia = $original->competencia->toDateString();
        $zip = $this->get($this->urlEmpresa($this->empresa, "/notas/zip?de={$dia}&ate={$dia}"))->assertOk()->streamedContent();
        $this->assertStringContainsString("-substituida-{$original->id}-evento-substituicao.xml", $zip);
    }

    #[Test]
    public function substituta_recusada_nao_mexe_na_original(): void
    {
        $original = $this->autorizada();
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;

        $this->postJson($this->urlEmpresa($this->empresa, "/notas/{$original->id}/substituir"), $this->dadosNota([
            'codigoMotivo' => '99', 'motivo' => 'Correção do valor do serviço prestado',
        ]))->assertCreated();

        $this->assertSame('autorizada', $original->refresh()->status->value);
    }

    #[Test]
    public function uma_substituta_por_vez(): void
    {
        $original = $this->autorizada();
        $this->emissor->cenario = SituacaoEmissaoEnum::INCERTA;
        $corpo = fn () => $this->dadosNota(['codigoMotivo' => '99', 'motivo' => 'Correção do valor do serviço prestado']);

        $this->postJson($this->urlEmpresa($this->empresa, "/notas/{$original->id}/substituir"), $corpo())->assertCreated();
        $this->postJson($this->urlEmpresa($this->empresa, "/notas/{$original->id}/substituir"), $corpo())
            ->assertStatus(409)->assertJsonPath('erro.codigo', 'OPERACAO_NOTA_EM_ANDAMENTO');
    }
}
