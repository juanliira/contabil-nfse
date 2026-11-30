<?php

declare(strict_types=1);

namespace Tests\Feature\Nota;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Permissao\PapelEnum;
use App\Integrations\Nfse\EmissorNfseFalso;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Integrations\Nfse\ErroSefin;
use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Jobs\Nota\EmitirNotaJob;
use App\Models\Atividade;
use App\Models\Auditoria;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\NotaFiscal;
use App\Models\User;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Nota\EnvioNotaService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaCertificados;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class EmissaoNotaTest extends TestCase
{
    use CriaCertificados, CriaContas, CriaEmpresas, RefreshDatabase;

    private const string CNPJ = '11222333000181';

    private const string CNPJ_TOMADOR = '11444777000161';

    private User $dono;

    private User $cliente;

    private Empresa $empresa;

    private Atividade $atividade;

    private EmissorNfseFalso $emissor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
        $this->cliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->empresa = $this->criarEmpresa($this->dono, ['cnpj' => self::CNPJ], cliente: $this->cliente);
        $this->atividade = Atividade::query()->create([
            'conta_id' => $this->empresa->conta_id, 'empresa_id' => $this->empresa->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Desenvolvimento de software', 'padrao' => true,
        ]);
        app(CertificadoServiceInterface::class)->enviar($this->dono, $this->empresa, $this->arquivoPfx($this->gerarPfx(self::CNPJ, 'senha-a1')), 'senha-a1');
        $this->emissor = $this->app->make(EmissorNfseInterface::class);
    }

    /** @param  array<string, mixed>  $extra */
    private function emitir(User $quem, array $extra = [], ?Empresa $empresa = null)
    {
        $this->actingAs($quem);

        return $this->postJson($this->urlEmpresa($empresa ?? $this->empresa, '/notas'), [
            'referencia' => (string) Str::uuid(),
            'tomador' => ['documento' => '11.444.777/0001-61', 'nome' => 'CLIENTE EXEMPLO S.A.', 'email' => 'financeiro@exemplo.invalid'],
            'valor' => '1500.00',
            'descricao' => 'Desenvolvimento referente a novembro',
            ...$extra,
        ]);
    }

    private function agendar(array $extra = [])
    {
        $this->actingAs($this->cliente)->withSession(['reautenticado_em' => now()->timestamp]);

        return $this->postJson($this->urlEmpresa($this->empresa, '/agendamentos'), [
            'referencia' => (string) Str::uuid(), 'atividadeId' => $this->atividade->id,
            'valor' => '1500.00', 'descricao' => 'Serviço de {mes} de {ano} ({competencia}), anterior {mes_anterior}',
            'diaDoMes' => 31, 'municipioPrestacaoIbge' => $this->empresa->municipio_ibge,
            ...$extra,
        ]);
    }

    #[Test]
    public function agenda_mensal_emite_no_dia_uma_vez_por_competencia(): void
    {
        $inicio = now()->addMonthNoOverflow()->startOfMonth();
        while ($inicio->daysInMonth === 31) {
            $inicio->addMonth();
        }
        $dia = $inicio->endOfMonth();
        $fim = $dia->copy()->addMonthNoOverflow()->endOfMonth();
        $referencia = (string) Str::uuid();
        $id = $this->agendar(['inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString(), 'referencia' => $referencia])
            ->assertCreated()->assertJsonPath('payload.proximaEmissao', $dia->toDateString())->json('payload.id');
        $this->agendar(['inicio' => $inicio->toDateString(), 'referencia' => $referencia])
            ->assertOk()->assertJsonPath('payload.id', $id);

        $this->travelTo($dia->copy()->subDay());
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->assertDatabaseCount('notas_fiscais', 0);

        $this->travelTo($dia);
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $nota = $this->nota();
        $this->assertSame('autorizada', $nota->status->value);
        $this->assertSame($dia->toDateString(), $nota->competencia->toDateString());
        $this->assertSame("agendamento:{$id}:".$dia->format('Y-m'), $nota->referencia);
        $this->assertSame($id, $nota->agendamento_id);
        $this->assertStringContainsString($dia->format('m/Y'), $nota->descricao);
        $this->assertStringNotContainsString('{', $nota->descricao);
        $this->assertCount(1, $this->emissor->enviadas);
        $this->assertDatabaseCount('notas_fiscais', 1);
        $this->getJson('/api/conta/'.$this->dono->conta->external_id.'/agendamentos')->assertOk()
            ->assertJsonPath('payload.0.ultimaNotaId', $nota->id);

        $this->travelTo($fim);
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->assertDatabaseCount('notas_fiscais', 2);
        $this->assertCount(2, $this->emissor->enviadas);
        $this->assertSame("agendamento:{$id}:".$fim->format('Y-m'), $this->nota()->referencia);
        $this->getJson('/api/conta/'.$this->dono->conta->external_id.'/agendamentos')->assertOk()
            ->assertJsonPath('payload.0.proximaEmissao', null);
    }

    #[Test]
    public function pausa_e_retomada_preservam_o_proximo_mes_sem_emitir_competencia_passada(): void
    {
        $inicio = now()->addMonthNoOverflow()->startOfMonth();
        $id = $this->agendar(['inicio' => $inicio->toDateString(), 'diaDoMes' => 1])->assertCreated()->json('payload.id');
        $url = $this->urlEmpresa($this->empresa, "/agendamentos/{$id}");
        $this->patchJson($url, ['pausado' => true])->assertOk()->assertJsonPath('payload.pausado', true);
        $this->travelTo($inicio->copy()->addDay());
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->assertDatabaseCount('notas_fiscais', 0);

        $this->withSession(['reautenticado_em' => now()->timestamp]);
        $this->patchJson($url, ['pausado' => false])->assertOk()
            ->assertJsonPath('payload.proximaEmissao', $inicio->copy()->addMonth()->toDateString());
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->assertDatabaseCount('notas_fiscais', 0);
    }

    #[Test]
    public function rejeicao_agendada_vira_pendencia_para_cliente_e_escritorio(): void
    {
        $id = $this->agendar(['diaDoMes' => now()->day])->assertCreated()->json('payload.id');
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->getJson($this->urlEmpresa($this->empresa, '/notas/resumo'))->assertOk()
            ->assertJsonPath('payload.agendamentosComFalha.0.id', $id)
            ->assertJsonPath('payload.agendamentosComFalha.0.ultimaNotaStatus', 'rejeitada');
        $this->actingAs($this->dono)->getJson('/api/conta/'.$this->dono->conta->external_id.'/notas/resumo')->assertOk()
            ->assertJsonPath('payload.agendamentosComFalha.0.id', $id);
    }

    #[Test]
    public function troca_de_ambiente_impede_emissao_automatica_e_cliente_alheio_nao_pausa(): void
    {
        $id = $this->agendar(['diaDoMes' => now()->day])->assertCreated()->json('payload.id');
        $outro = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->actingAs($outro)->patchJson($this->urlEmpresa($this->empresa, "/agendamentos/{$id}"), ['pausado' => true])->assertNotFound();
        $this->getJson('/api/conta/'.$this->dono->conta->external_id.'/agendamentos')->assertOk()->assertJsonCount(0, 'payload');

        $this->empresa->update(['ambiente_emissao' => AmbienteEmissaoEnum::PRODUCAO]);
        $this->artisan('notas:emitir-agendadas')->assertSuccessful();
        $this->assertDatabaseCount('notas_fiscais', 0);
        $this->actingAs($this->cliente)->getJson($this->urlEmpresa($this->empresa, '/notas/resumo'))->assertOk()
            ->assertJsonPath('payload.agendamentosComFalha.0.id', $id);
    }

    private function nota(): NotaFiscal
    {
        return NotaFiscal::query()->withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    #[Test]
    public function e0120_reenvia_sem_im_e_guarda_a_regra_para_a_proxima_nota(): void
    {
        $emissor = $this->partialMock(EmissorNfseInterface::class);
        $emissor->shouldReceive('consultarConvenio')->andReturn(['parametrosConvenio' => ['aderenteEmissorNacional' => 1]]);
        $emissor->shouldReceive('emitir')->once()->ordered()->andReturnUsing(function ($xml, $id) {
            $this->assertStringContainsString('<IM>'.$this->empresa->inscricao_municipal.'</IM>', $xml);

            return new ResultadoEmissao(SituacaoEmissaoEnum::REJEITADA, $id, erros: [new ErroSefin('E0120', 'IM não deve ser informada.')]);
        });
        $emissor->shouldReceive('emitir')->twice()->ordered()->andReturnUsing(function ($xml, $id, $ambiente, $credencial) {
            $this->assertStringNotContainsString('<IM>', $xml);

            return $this->emissor->emitir($xml, $id, $ambiente, $credencial);
        });

        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        $this->assertSame('autorizada', $nota->status->value);
        $this->assertStringContainsString('Id="'.$nota->id_dps.'"', $this->emissor->enviadas[0]);
        $this->assertSame(2, $this->empresa->refresh()->proximo_numero_dps);
        $this->assertDatabaseHas('contextos_emissao', ['empresa_id' => $this->empresa->id, 'ambiente' => $nota->ambiente->value, 'informar_im' => false]);
        $this->assertSame('E0120', $nota->correcao_im_dps);
        $this->assertNotNull($nota->dados_fiscais['inscricao_municipal']);
        $this->assertNotNull($this->empresa->inscricao_municipal);

        $this->emitir($this->cliente)->assertCreated();
        $this->assertSame('autorizada', $this->nota()->status->value);
    }

    #[Test]
    public function xml_e_recuperado_depois_de_falha_no_bucket_sem_reemitir(): void
    {
        $disco = Storage::disk('s3');
        $armazenamento = \Mockery::mock($disco);
        $armazenamento->shouldReceive('put')->once()->with(\Mockery::pattern('/\/nfse-[0-9]+\.xml$/'), \Mockery::type('string'))
            ->andReturnFalse();
        Storage::set('s3', $armazenamento);

        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        $this->assertSame('autorizada', $nota->status->value);
        $this->assertNull($nota->xml_caminho);
        $this->assertNotNull($nota->recuperar_xml_em);

        Storage::set('s3', $disco);
        $this->travel(2)->minutes();
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $nota->refresh();
        $this->assertNull($nota->recuperar_xml_em);
        Storage::disk('s3')->assertExists($nota->xml_caminho);
        $this->assertCount(1, $this->emissor->enviadas);
    }

    #[Test]
    public function ambiente_de_teste_nao_altera_rbt12_de_producao_e_local_e_explicito(): void
    {
        $this->emitir($this->cliente, ['competencia' => now()->subMonthNoOverflow()->toDateString()])->assertCreated();
        $this->empresa->update(['ambiente_emissao' => AmbienteEmissaoEnum::PRODUCAO]);

        $this->emitir($this->cliente)->assertUnprocessable();
        $this->emitir($this->cliente, ['municipioPrestacaoIbge' => '3304557'])->assertCreated();

        $nota = $this->nota();
        $this->assertSame(AmbienteEmissaoEnum::PRODUCAO, $nota->ambiente);
        $this->assertSame('autorizada', $nota->status->value);
        $this->assertSame('0.00', $nota->dados_fiscais['rbt12']);
        $this->assertStringContainsString('<cLocPrestacao>3304557</cLocPrestacao>', $this->emissor->enviadas[1]);
    }

    #[Test]
    public function cliente_emite_e_a_nota_sai_autorizada_com_xml_e_linha_do_tempo(): void
    {
        $resposta = $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();

        $this->assertSame('autorizada', $nota->status->value);
        $this->assertNotNull($nota->chave_acesso);
        $this->assertNotNull($nota->numero_nfse);
        $this->assertSame($this->cliente->id, $nota->emitida_por);
        Storage::disk('s3')->assertExists($nota->xml_caminho);
        $this->assertSame(['criada', 'enviada', 'autorizada', 'email_enviado'], $nota->eventos()->pluck('tipo')->map->value->all());
        $this->assertSame(2, $this->empresa->refresh()->proximo_numero_dps);

        // RN8 na DPS: Anexo III sem receita nos 12 meses = 6% (pTotTribSN).
        $this->assertSame('90.00', (string) $nota->imposto_estimado);
        $this->assertStringContainsString('<pTotTribSN>6.00</pTotTribSN>', $this->emissor->enviadas[0]);
        $this->assertStringContainsString('<CNPJ>'.self::CNPJ_TOMADOR.'</CNPJ>', $this->emissor->enviadas[0]);
        $this->assertSame('processando', $resposta->json('payload.status'));

        $this->assertSame(1, Auditoria::query()->withoutGlobalScopes()->where('event', 'nota_status_alterado')->count());
    }

    #[Test]
    public function mesma_referencia_devolve_a_mesma_nota_sem_novo_envio_nem_numero(): void
    {
        $referencia = (string) Str::uuid();
        $primeira = $this->emitir($this->cliente, ['referencia' => $referencia])->assertCreated();
        // Duplo clique, ou o mesmo pedido repetido depois de uma queda de rede.
        $segunda = $this->emitir($this->cliente, ['referencia' => $referencia, 'valor' => '9999.00'])->assertOk();

        $this->assertSame($primeira->json('payload.id'), $segunda->json('payload.id'));
        $this->assertSame('1500.00', $segunda->json('payload.valorServico'));
        $this->assertCount(1, $this->emissor->enviadas);
        $this->assertSame(1, NotaFiscal::query()->withoutGlobalScopes()->count());
        $this->assertSame(2, $this->empresa->refresh()->proximo_numero_dps);
    }

    #[Test]
    public function o_banco_recusa_duas_notas_com_a_mesma_referencia_ou_o_mesmo_numero(): void
    {
        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();

        $this->expectException(UniqueConstraintViolationException::class);
        NotaFiscal::query()->withoutGlobalScopes()->create([...$nota->getAttributes(), 'id' => null, 'referencia' => 'outra']);
    }

    #[Test]
    public function o_banco_recusa_vincular_atividade_de_outra_empresa_da_mesma_conta(): void
    {
        $this->emitir($this->cliente)->assertCreated();
        $outra = $this->criarEmpresa($this->dono);
        $atividade = Atividade::query()->create([
            'conta_id' => $outra->conta_id, 'empresa_id' => $outra->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Software',
        ]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('notas_atividade_fk');
        $this->nota()->update(['atividade_id' => $atividade->id]);
    }

    #[Test]
    public function e0014_seguido_de_consulta_sem_nota_permanece_incerta_sem_reenvio(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::DUPLICADA;
        $this->emitir($this->cliente)->assertCreated();

        $nota = $this->nota();
        $this->assertSame('incerta', $nota->status->value);
        $this->assertTrue($nota->bloquear_reenvio);

        $this->travel(2)->minutes();
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $this->assertSame('incerta', $nota->refresh()->status->value);
        $this->assertCount(1, $this->emissor->enviadas);
    }

    #[Test]
    public function worker_cancela_o_primeiro_envio_se_o_cliente_perdeu_o_vinculo(): void
    {
        Queue::fake([EmitirNotaJob::class]);
        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        $this->empresa->usuarios()->detach($this->cliente->id);

        app(EnvioNotaService::class)->enviar($nota->id);

        $this->assertSame('rejeitada', $nota->refresh()->status->value);
        $this->assertSame('AUTORIZACAO_EMISSAO_REVOGADA', $nota->rejeicao_codigo);
        $this->assertNull($nota->primeiro_envio_em);
        $this->assertCount(0, $this->emissor->enviadas);
    }

    #[Test]
    public function timeout_deixa_incerta_e_a_consulta_acha_a_nota_sem_reenviar(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::INCERTA;

        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        $this->assertSame('incerta', $nota->status->value);
        $this->assertNotNull($nota->proxima_consulta_em);

        $this->empresa->usuarios()->detach($this->cliente->id);
        $this->travelTo(now()->addMinutes(2));
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $nota->refresh();
        $this->assertSame('autorizada', $nota->status->value);
        $this->assertNotNull($nota->xml_caminho);
        $this->assertCount(1, $this->emissor->enviadas);
        $this->assertContains('consultada', $nota->eventos()->pluck('tipo')->map->value->all());
    }

    #[Test]
    public function incerta_sem_nota_na_sefin_continua_em_conciliacao_se_o_autor_perdeu_o_vinculo(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::INCERTA;
        $this->emissor->incertaGeraNota = false;
        $this->emitir($this->cliente)->assertCreated();
        $this->empresa->usuarios()->detach($this->cliente->id);

        $this->travelTo(now()->addMinutes(2));
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $this->assertSame('incerta', $this->nota()->status->value);
        $this->assertNotNull($this->nota()->proxima_consulta_em);
        $this->assertCount(1, $this->emissor->enviadas);
    }

    #[Test]
    public function incerta_que_nao_chegou_e_reenviada_com_o_mesmo_numero(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::INCERTA;
        $this->emissor->incertaGeraNota = false;
        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();

        $this->emissor->cenario = SituacaoEmissaoEnum::AUTORIZADA;
        $this->travelTo(now()->addMinutes(2));
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $nota->refresh();
        $this->assertSame('autorizada', $nota->status->value);
        $this->assertCount(2, $this->emissor->enviadas);
        // O mesmo Id de DPS nas duas tentativas: se a primeira tivesse chegado, a Sefin recusaria a segunda (E0014).
        $this->assertSame(2, substr_count(implode('', $this->emissor->enviadas), 'Id="'.$nota->id_dps.'"'));
        $this->assertSame(2, $this->empresa->refresh()->proximo_numero_dps);
        $this->assertContains('reenvio', $nota->eventos()->pluck('tipo')->map->value->all());
    }

    #[Test]
    public function sem_resposta_na_consulta_espera_mais_e_nunca_reenvia_as_cegas(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::INCERTA;
        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        $primeira = $nota->proxima_consulta_em;

        // Certificado some: a consulta não acontece, a nota continua incerta e a espera cresce.
        Certificado::query()->withoutGlobalScopes()->update(['ativo' => false]);
        $this->travelTo(now()->addMinutes(2));
        $this->artisan('notas:consultar-incertas')->assertSuccessful();

        $nota->refresh();
        $this->assertSame('incerta', $nota->status->value);
        $this->assertSame(1, $nota->tentativas_consulta);
        $this->assertTrue($nota->proxima_consulta_em->greaterThan($primeira));
        $this->assertCount(1, $this->emissor->enviadas);
    }

    #[Test]
    public function envio_interrompido_vira_incerta_em_vez_de_reenviar(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::INCERTA;
        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        // Simula o worker que caiu depois de marcar o envio e antes de gravar a resposta.
        NotaFiscal::query()->withoutGlobalScopes()->whereKey($nota->id)->update(['status' => 'processando']);

        EmitirNotaJob::dispatchSync($nota->id);

        $this->assertSame('incerta', $nota->refresh()->status->value);
        $this->assertCount(1, $this->emissor->enviadas);
    }

    #[Test]
    public function nota_parada_em_processando_volta_para_a_fila(): void
    {
        // Job perdido antes de enviar (worker morto): sem enviada_em.
        Queue::fake();
        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        Queue::assertPushed(EmitirNotaJob::class, 1);

        $this->travelTo(now()->addMinutes(3));
        $this->artisan('notas:consultar-incertas');
        Queue::assertPushed(EmitirNotaJob::class, 1);

        $this->travelTo(now()->addMinutes(3));
        $this->artisan('notas:consultar-incertas')->expectsOutputToContain('Notas paradas retomadas: 1.');
        Queue::assertPushed(EmitirNotaJob::class, 2);
        $this->assertSame('processando', $nota->refresh()->status->value);
    }

    #[Test]
    public function rejeitada_guarda_o_codigo_e_a_mensagem_da_sefin(): void
    {
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;

        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();

        $this->assertSame('rejeitada', $nota->status->value);
        $this->assertSame('E0166', $nota->rejeicao_codigo);
        $this->assertStringContainsString('Simples Nacional', (string) $nota->rejeicao_mensagem);
        $this->getJson($this->urlEmpresa($this->empresa, "/notas/{$nota->id}"))
            ->assertOk()->assertJsonPath('payload.rejeicao.codigo', 'E0166');
    }

    #[Test]
    public function municipio_fora_do_emissor_nacional_nao_envia_e_vira_pendencia(): void
    {
        $this->emissor->aderenteEmissorNacional = 0;

        $this->emitir($this->cliente)->assertCreated();

        $this->assertSame('MUNICIPIO_FORA_EMISSOR_NACIONAL', $this->nota()->rejeicao_codigo);
        $this->assertSame([], $this->emissor->enviadas);
        $this->assertDatabaseHas('contextos_emissao', ['empresa_id' => $this->empresa->id, 'convenio' => false]);
        $this->emitir($this->cliente)->assertStatus(422)->assertJsonPath('erro.codigo', 'EMPRESA_NAO_PODE_EMITIR');
    }

    #[Test]
    public function empresa_sem_certificado_nao_emite_e_diz_o_que_falta(): void
    {
        Certificado::query()->withoutGlobalScopes()->delete();

        $this->emitir($this->cliente)->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'EMPRESA_NAO_PODE_EMITIR')
            ->assertJsonFragment(['mensagem' => 'A empresa ainda não pode emitir: Falta o certificado digital A1 (enviado pelo escritório).']);
        $this->assertSame(0, NotaFiscal::query()->withoutGlobalScopes()->count());
        $this->assertSame(1, $this->empresa->refresh()->proximo_numero_dps);
    }

    #[Test]
    public function recorte_cliente_de_outra_empresa_e_outra_conta_recebem_404(): void
    {
        $outroCliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->emitir($outroCliente)->assertNotFound();

        $outroDono = $this->criarUsuario(PapelEnum::DONO);
        $this->actingAs($outroDono);
        $this->postJson("/api/conta/{$outroDono->conta->external_id}/empresas/{$this->empresa->id}/notas", [
            'referencia' => 'x', 'valor' => '10.00', 'descricao' => 'Teste',
        ])->assertNotFound();

        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();
        $this->actingAs($outroCliente);
        $this->getJson($this->urlEmpresa($this->empresa, "/notas/{$nota->id}"))->assertNotFound();
        $this->getJson($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/xml"))->assertNotFound();
    }

    #[Test]
    public function regras_da_sefin_sao_conferidas_antes_de_gastar_numero(): void
    {
        $this->emitir($this->cliente, ['issRetido' => true])->assertStatus(422)->assertJsonPath('erro.codigo', 'DADOS_NOTA_INVALIDOS');

        $this->atividade->update(['codigo_tributacao_nacional' => '070202', 'item_lista_servico' => '07.02']);
        $this->emitir($this->cliente)->assertStatus(422)->assertJsonFragment(['mensagem' => 'Serviço de construção: informe o CNO ou o endereço da obra (regra E0370 da Sefin).']);

        $this->assertSame(1, $this->empresa->refresh()->proximo_numero_dps);

        $this->emitir($this->cliente, ['obra' => ['cno' => '12.345.67890/12']])->assertCreated();
        $this->assertStringContainsString('<obra><cObra>123456789012</cObra></obra>', $this->emissor->enviadas[0]);
    }

    #[Test]
    public function validacao_dos_campos(): void
    {
        $this->emitir($this->cliente, ['valor' => '0'])->assertStatus(422)->assertJsonValidationErrors('valor', 'erro.detalhes');
        $this->emitir($this->cliente, ['valor' => '12,50'])->assertStatus(422)->assertJsonValidationErrors('valor', 'erro.detalhes');
        $this->emitir($this->cliente, ['competencia' => now()->addMonth()->toDateString()])->assertStatus(422)->assertJsonValidationErrors('competencia', 'erro.detalhes');
        $this->emitir($this->cliente, ['tomador' => ['documento' => '11.111.111/1111-11', 'nome' => 'X']])->assertStatus(422)->assertJsonValidationErrors('tomador.documento', 'erro.detalhes');
        $this->emitir($this->cliente, ['descricao' => '   '])->assertStatus(422);
    }

    #[Test]
    public function sem_tomador_e_com_cpf(): void
    {
        $this->emitir($this->cliente, ['tomador' => null])->assertCreated();
        $this->assertStringNotContainsString('<toma>', $this->emissor->enviadas[0]);

        $this->emitir($this->cliente, ['tomador' => ['documento' => '529.982.247-25', 'nome' => 'MARIA EXEMPLO']])->assertCreated();
        $this->assertStringContainsString('<CPF>52998224725</CPF>', $this->emissor->enviadas[1]);
    }

    #[Test]
    public function copia_fiscal_nao_muda_quando_a_atividade_muda_depois(): void
    {
        $this->emitir($this->cliente)->assertCreated();
        $this->atividade->update(['descricao' => 'Outra descrição']);

        $this->getJson($this->urlEmpresa($this->empresa, "/notas/{$this->nota()->id}"))
            ->assertJsonPath('payload.atividade.descricao', 'Desenvolvimento de software');
    }

    #[Test]
    public function lista_filtra_e_busca(): void
    {
        $this->emitir($this->cliente)->assertCreated();
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;
        $this->emitir($this->cliente, ['tomador' => ['documento' => '529.982.247-25', 'nome' => 'MARIA EXEMPLO']])->assertCreated();

        $url = $this->urlEmpresa($this->empresa, '/notas');
        $this->getJson($url)->assertOk()->assertJsonCount(2, 'payload')
            ->assertJsonMissingPath('payload.0.tomador.documento')
            ->assertJsonMissingPath('payload.0.tomador.email')
            ->assertJsonMissingPath('payload.0.chaveAcesso');
        $this->getJson($url.'?status=rejeitada')->assertJsonCount(1, 'payload')->assertJsonPath('payload.0.tomador.nome', 'MARIA EXEMPLO');
        $this->getJson($url.'?busca=cliente exemplo')->assertJsonCount(1, 'payload');
        $this->getJson($url.'?busca=529.982')->assertJsonCount(1, 'payload');
    }

    #[Test]
    public function lista_da_conta_respeita_o_recorte_do_cliente(): void
    {
        $outraEmpresa = $this->criarEmpresa($this->dono, ['cnpj' => '11444777000161']);
        Atividade::query()->create([
            'conta_id' => $outraEmpresa->conta_id, 'empresa_id' => $outraEmpresa->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Outra', 'padrao' => true,
        ]);
        app(CertificadoServiceInterface::class)->enviar($this->dono, $outraEmpresa, $this->arquivoPfx($this->gerarPfx('11444777000161', 's')), 's');
        $this->emitir($this->cliente)->assertCreated();
        $this->emitir($this->dono, [], $outraEmpresa)->assertCreated();

        $url = "/api/conta/{$this->dono->conta->external_id}/notas";
        $this->actingAs($this->dono)->getJson($url)->assertOk()->assertJsonCount(2, 'payload')->assertJsonPath('payload.0.empresa.id', $outraEmpresa->id);
        $this->getJson($url.'?empresaId='.$this->empresa->id)->assertJsonCount(1, 'payload');
        // O cliente só vê as notas das empresas dele, mesmo pedindo a outra.
        $this->actingAs($this->cliente)->getJson($url)->assertJsonCount(1, 'payload')->assertJsonPath('payload.0.empresa.id', $this->empresa->id);
        $this->getJson($url.'?empresaId='.$outraEmpresa->id)->assertJsonCount(0, 'payload');
    }

    #[Test]
    public function zip_do_periodo_traz_xml_e_pdf(): void
    {
        $this->emitir($this->cliente)->assertCreated();
        $this->emitir($this->cliente, ['competencia' => now()->subYears(2)->toDateString()])->assertCreated();
        $hoje = now()->toDateString();

        $resposta = $this->get($this->urlEmpresa($this->empresa, "/notas/zip?de={$hoje}&ate={$hoje}"))->assertOk();
        $arquivo = sys_get_temp_dir().'/notas-'.bin2hex(random_bytes(4)).'.zip';
        file_put_contents($arquivo, $resposta->streamedContent());
        $zip = new \PharData($arquivo, 0, null, \Phar::ZIP);
        $nomes = [];
        foreach (new \RecursiveIteratorIterator($zip) as $item) {
            $nomes[] = basename((string) $item);
        }
        unlink($arquivo);

        $this->assertCount(2, $nomes);
        $this->assertCount(1, array_filter($nomes, fn ($n) => str_ends_with($n, '.xml')));
        $this->assertCount(1, array_filter($nomes, fn ($n) => str_ends_with($n, '.pdf')));
        $this->get($this->urlEmpresa($this->empresa, '/notas/zip?de=2024-01-01&ate=2026-01-01'))->assertStatus(422);
    }

    #[Test]
    public function zip_informa_documentos_ausentes_e_limite_excedido(): void
    {
        $id = $this->emitir($this->cliente)->assertCreated()->json('payload.id');
        $segunda = $this->emitir($this->cliente)->assertCreated()->json('payload.id');
        $producao = $this->emitir($this->cliente)->assertCreated()->json('payload.id');
        NotaFiscal::query()->whereKey($id)->update(['xml_caminho' => null, 'pdf_caminho' => null]);
        NotaFiscal::query()->whereKey($producao)->update(['ambiente' => AmbienteEmissaoEnum::PRODUCAO->value]);
        config(['nfse.zip_limite_notas' => 1]);
        $hoje = now()->toDateString();

        $url = $this->urlEmpresa($this->empresa, "/notas/zip?de={$hoje}&ate={$hoje}");
        $resposta = $this->get($url)->assertOk()->assertHeader('X-Proximo-Cursor', (string) $id);
        $arquivo = sys_get_temp_dir().'/notas-'.bin2hex(random_bytes(4)).'.zip';
        try {
            file_put_contents($arquivo, $resposta->streamedContent());
            $zip = new \PharData($arquivo, 0, null, \Phar::ZIP);
            $pendencias = $zip['PENDENCIAS.txt']->getContent();
            $this->assertStringContainsString('XML indisponível', $pendencias);
            $this->assertStringContainsString('PDF indisponível', $pendencias);
            $this->assertStringContainsString('excedeu o limite', $pendencias);
        } finally {
            unlink($arquivo);
        }

        $pagina = $this->get($url.'&apos='.$id)->assertOk()->assertHeaderMissing('X-Proximo-Cursor');
        $this->assertStringContainsString("-autorizada-{$segunda}.xml", $pagina->streamedContent());
        $this->assertStringNotContainsString("-autorizada-{$producao}.xml", $pagina->streamedContent());

        $paginaProducao = $this->get($url.'&ambiente=producao')->assertOk()->assertHeaderMissing('X-Proximo-Cursor');
        $this->assertStringContainsString("-autorizada-{$producao}.xml", $paginaProducao->streamedContent());
        $this->assertStringNotContainsString("-autorizada-{$segunda}.xml", $paginaProducao->streamedContent());
    }

    #[Test]
    public function atividade_diz_quando_exige_obra(): void
    {
        $this->actingAs($this->cliente)->getJson($this->urlEmpresa($this->empresa, '/atividades'))->assertJsonPath('payload.0.exigeObra', false);
        $this->atividade->update(['codigo_tributacao_nacional' => '070202', 'item_lista_servico' => '07.02']);
        $this->getJson($this->urlEmpresa($this->empresa, '/atividades'))->assertJsonPath('payload.0.exigeObra', true);
    }

    #[Test]
    public function resumo_da_empresa_sem_nota_nao_inventa_numero(): void
    {
        $this->actingAs($this->cliente)->getJson($this->urlEmpresa($this->empresa, '/notas/resumo'))
            ->assertOk()
            ->assertJsonPath('payload.mes.faturamento', '0.00')
            ->assertJsonPath('payload.das', null)
            ->assertJsonPath('payload.limiteSimples', '4800000.00')
            ->assertJsonCount(6, 'payload.historico');
    }

    #[Test]
    public function resumo_da_carteira_traz_o_mes_anterior_e_seis_meses_de_historico(): void
    {
        $this->emitir($this->cliente, ['valor' => '1000.00'])->assertCreated();
        $mes = now()->format('Y-m');

        $this->actingAs($this->dono)->getJson('/api/conta/'.$this->dono->conta->external_id."/notas/resumo?mes={$mes}")
            ->assertOk()
            ->assertJsonPath('payload.mes.faturamento', '1000.00')
            ->assertJsonPath('payload.mesAnterior.faturamento', '0.00')
            ->assertJsonPath('payload.mesAnterior.notas', 0)
            ->assertJsonCount(6, 'payload.historico')
            ->assertJsonPath('payload.historico.5.competencia', $mes)
            ->assertJsonPath('payload.historico.5.notas', 1)
            ->assertJsonPath('payload.historico.4.faturamento', '0.00');
    }

    #[Test]
    public function resumo_da_empresa_soma_so_as_vigentes_e_estima_o_das(): void
    {
        $this->empresa->update(['receita_inicial_12m' => '0.00']);
        $this->emitir($this->cliente, ['valor' => '1000.00'])->assertCreated();
        $this->emitir($this->cliente, ['valor' => '500.00'])->assertCreated();
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;
        $this->emitir($this->cliente, ['valor' => '9999.00'])->assertCreated();
        $mes = now()->format('Y-m');

        $this->getJson($this->urlEmpresa($this->empresa, "/notas/resumo?mes={$mes}"))
            ->assertOk()
            ->assertJsonPath('payload.competencia', $mes)
            ->assertJsonPath('payload.mes.faturamento', '1500.00')
            ->assertJsonPath('payload.mes.notas', 2)
            // Anexo III, sem receita anterior: 6% de 1.500 = 90, dividido pela repartição oficial.
            ->assertJsonPath('payload.das.impostoEstimado', '90.00')
            ->assertJsonPath('payload.das.partilha.iss', '30.15')
            ->assertJsonPath('payload.historico.5.competencia', $mes);
    }

    #[Test]
    public function resumo_da_carteira_mostra_o_que_pede_atencao_no_recorte(): void
    {
        $this->emitir($this->cliente)->assertCreated();
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;
        $this->emitir($this->cliente)->assertCreated();
        $url = "/api/conta/{$this->dono->conta->external_id}/notas/resumo";

        $this->actingAs($this->dono)->getJson($url)
            ->assertOk()
            ->assertJsonPath('payload.mes.notas', 1)
            ->assertJsonCount(1, 'payload.rejeitadas')
            ->assertJsonPath('payload.rejeitadas.0.empresa.id', $this->empresa->id)
            ->assertJsonCount(2, 'payload.recentes');

        $outroCliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        $this->actingAs($outroCliente)->getJson($url)->assertOk()->assertJsonPath('payload.mes.notas', 0)->assertJsonCount(0, 'payload.recentes');
    }

    #[Test]
    public function xml_baixa_autenticado_e_sem_cache(): void
    {
        $this->emitir($this->cliente)->assertCreated();
        $nota = $this->nota();

        $resposta = $this->get($this->urlEmpresa($this->empresa, "/notas/{$nota->id}/xml"))->assertOk();

        $this->assertStringContainsString($nota->chave_acesso, $resposta->getContent());
        $this->assertStringContainsString('no-store', (string) $resposta->headers->get('Cache-Control'));
        $this->assertStringContainsString('attachment', (string) $resposta->headers->get('Content-Disposition'));
        $this->assertArrayNotHasKey('xmlCaminho', $this->getJson($this->urlEmpresa($this->empresa, "/notas/{$nota->id}"))->json('payload'));
    }

    #[Test]
    public function estimativa_e_tomadores_recentes_com_a_ultima_nota(): void
    {
        $this->actingAs($this->cliente);
        $this->getJson($this->urlEmpresa($this->empresa, '/notas/estimativa?valor=1000.00'))
            ->assertOk()->assertJsonPath('payload.impostoEstimado', '60.00')->assertJsonPath('payload.aliquotaEfetiva', '6.0000');

        $this->emitir($this->cliente)->assertCreated();
        $this->getJson($this->urlEmpresa($this->empresa, '/tomadores'))
            ->assertOk()
            ->assertJsonPath('payload.0.documento', self::CNPJ_TOMADOR)
            ->assertJsonPath('payload.0.ultimaNota.valorServico', '1500.00')
            ->assertJsonPath('payload.0.ultimaNota.descricao', 'Desenvolvimento referente a novembro');
    }

    #[Test]
    public function erro_de_banco_nao_poe_o_sql_com_os_valores_no_log(): void
    {
        $mensagens = [];
        Event::listen(MessageLogged::class, function (MessageLogged $m) use (&$mensagens): void {
            $mensagens[] = $m->message.json_encode($m->context);
        });

        try {
            NotaFiscal::query()->withoutGlobalScopes()->insert(['descricao' => 'DADO SIGILOSO DO TOMADOR']);
        } catch (QueryException $e) {
            report($e);
        }

        $log = implode("\n", $mensagens);
        $this->assertStringContainsString('[Banco] falha na consulta', $log);
        $this->assertStringNotContainsString('SIGILOSO', $log);
    }

    #[Test]
    public function log_nao_leva_tomador_valor_nem_xml(): void
    {
        $mensagens = [];
        Event::listen(MessageLogged::class, function (MessageLogged $m) use (&$mensagens): void {
            $mensagens[] = $m->message.json_encode($m->context);
        });

        $this->emitir($this->cliente)->assertCreated();
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;
        $this->emitir($this->cliente)->assertCreated();

        $log = implode("\n", $mensagens);
        foreach ([self::CNPJ_TOMADOR, 'CLIENTE EXEMPLO', '1500', 'financeiro@', '<NFSe', 'Desenvolvimento referente'] as $proibido) {
            $this->assertStringNotContainsString($proibido, $log);
        }
    }
}
