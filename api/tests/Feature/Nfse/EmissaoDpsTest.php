<?php

declare(strict_types=1);

namespace Tests\Feature\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Permissao\PapelEnum;
use App\Exceptions\Certificado\CertificadoInvalidoException;
use App\Exceptions\Certificado\CertificadoNaoEncontradoException;
use App\Integrations\Nfse\EmissorNfseFalso;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Integrations\Nfse\SituacaoEmissaoEnum;
use App\Models\Atividade;
use App\Models\Auditoria;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\User;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use App\Services\Nfse\EmissaoDpsService;
use App\Services\Nfse\NumeracaoDps;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaDps;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class EmissaoDpsTest extends TestCase
{
    use CriaContas, CriaDps, CriaEmpresas, RefreshDatabase;

    private User $dono;

    private Empresa $empresa;

    private EmissorNfseFalso $emissor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
        $this->empresa = $this->criarEmpresa($this->dono, ['cnpj' => self::CNPJ_PRESTADOR]);
        Atividade::query()->create([
            'conta_id' => $this->empresa->conta_id, 'empresa_id' => $this->empresa->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Desenvolvimento', 'padrao' => true,
        ]);
        $this->emissor = $this->app->make(EmissorNfseInterface::class);
    }

    private function enviarCertificado(int $diasValidade = 365): void
    {
        app(CertificadoServiceInterface::class)->enviar($this->dono, $this->empresa, $this->arquivoPfx($this->gerarPfx(self::CNPJ_PRESTADOR, 'senha-a1', $diasValidade)), 'senha-a1');
    }

    private function servico(): EmissaoDpsService
    {
        return app(EmissaoDpsService::class);
    }

    #[Test]
    public function nos_testes_o_emissor_e_o_falso(): void
    {
        $this->assertInstanceOf(EmissorNfseFalso::class, $this->emissor);
    }

    #[Test]
    public function emite_com_o_certificado_guardado_e_audita_o_uso(): void
    {
        $this->enviarCertificado();

        $dps = $this->servico()->assinar($this->empresa, $this->dadosDps());
        $resultado = $this->servico()->enviar($dps);

        $this->assertSame(SituacaoEmissaoEnum::AUTORIZADA, $resultado->situacao);
        $this->assertNotNull($resultado->chaveAcesso);
        $this->assertStringContainsString('<Signature xmlns="http://www.w3.org/2000/09/xmldsig#">', $this->emissor->enviadas[0]);

        // Mesmo sem request (fila, comando), o uso do certificado fica no log de auditoria.
        $uso = Auditoria::query()->withoutGlobalScopes()->where('event', 'certificado_usado')->sole();
        $this->assertSame($this->empresa->conta_id, $uso->conta_id);
        $this->assertStringNotContainsString('senha-a1', Auditoria::query()->withoutGlobalScopes()->get()->toJson());
        $this->assertSame(0, Auditoria::query()->withoutGlobalScopes()->where('event', 'certificado_senha_revelada')->count());
    }

    #[Test]
    public function rejeitada_volta_com_os_codigos(): void
    {
        $this->enviarCertificado();
        $this->emissor->cenario = SituacaoEmissaoEnum::REJEITADA;

        $resultado = $this->servico()->enviar($this->servico()->assinar($this->empresa, $this->dadosDps()));

        $this->assertSame(SituacaoEmissaoEnum::REJEITADA, $resultado->situacao);
        $this->assertSame(['E0166'], $resultado->codigosDeErro());
    }

    #[Test]
    public function duplicada_de_uma_dps_nossa_e_recuperada_como_autorizada(): void
    {
        $this->enviarCertificado();
        $dps = $this->servico()->assinar($this->empresa, $this->dadosDps());
        $primeira = $this->servico()->enviar($dps);

        $this->emissor->cenario = SituacaoEmissaoEnum::DUPLICADA;
        $segunda = $this->servico()->enviar($dps);

        $this->assertSame(SituacaoEmissaoEnum::AUTORIZADA, $segunda->situacao);
        $this->assertSame($primeira->chaveAcesso, $segunda->chaveAcesso);
        $this->assertNotNull($segunda->xmlNfse);
    }

    #[Test]
    public function duplicada_sem_confirmacao_continua_incerta(): void
    {
        $this->enviarCertificado();
        $this->emissor->cenario = SituacaoEmissaoEnum::DUPLICADA;

        $resultado = $this->servico()->enviar($this->servico()->assinar($this->empresa, $this->dadosDps()));

        $this->assertSame(SituacaoEmissaoEnum::INCERTA, $resultado->situacao);
        $this->assertSame(['E0014'], $resultado->codigosDeErro());
    }

    #[Test]
    public function duplicada_com_o_mesmo_id_e_outro_valor_nao_vincula_a_nota(): void
    {
        $this->enviarCertificado();
        $original = $this->servico()->assinar($this->empresa, $this->dadosDps());
        $this->servico()->enviar($original);
        $this->emissor->cenario = SituacaoEmissaoEnum::DUPLICADA;

        $outra = $this->servico()->assinar($this->empresa, $this->dadosDps(['valorServico' => '12.50']));
        $resultado = $this->servico()->enviar($outra);

        $this->assertSame($original->id, $outra->id);
        $this->assertSame(SituacaoEmissaoEnum::INCERTA, $resultado->situacao);
        $this->assertNull($resultado->chaveAcesso);
    }

    #[Test]
    public function incerta_e_decidida_pela_consulta_sem_reenviar(): void
    {
        $this->enviarCertificado();
        $this->emissor->cenario = SituacaoEmissaoEnum::INCERTA;
        $dps = $this->servico()->assinar($this->empresa, $this->dadosDps());

        $resultado = $this->servico()->enviar($dps);
        $this->assertSame(SituacaoEmissaoEnum::INCERTA, $resultado->situacao);

        $reconciliada = $this->servico()->reconciliar($dps);

        $this->assertSame(SituacaoEmissaoEnum::AUTORIZADA, $reconciliada?->situacao);
        $this->assertCount(1, $this->emissor->enviadas);
    }

    #[Test]
    public function sem_certificado_nao_assina(): void
    {
        $this->expectException(CertificadoNaoEncontradoException::class);

        $this->servico()->assinar($this->empresa, $this->dadosDps());
    }

    #[Test]
    public function certificado_vencido_nao_assina(): void
    {
        $this->enviarCertificado();
        Certificado::query()->withoutGlobalScopes()->update(['valido_ate' => now()->subDay()]);

        $this->expectException(CertificadoInvalidoException::class);

        $this->servico()->assinar($this->empresa, $this->dadosDps());
    }

    #[Test]
    public function numeracao_e_sequencial_por_empresa_e_nao_entra_na_auditoria(): void
    {
        $outra = $this->criarEmpresa($this->dono);
        $numeracao = app(NumeracaoDps::class);
        config(['audit.console' => true]);
        $auditoriasAntes = Auditoria::query()->withoutGlobalScopes()->count();

        $this->assertSame(['serie' => '1', 'numero' => 1], $numeracao->reservar($this->empresa));
        $this->assertSame(['serie' => '1', 'numero' => 2], $numeracao->reservar($this->empresa));
        $this->assertSame(['serie' => '1', 'numero' => 1], $numeracao->reservar($outra));

        $this->assertSame(3, $this->empresa->refresh()->proximo_numero_dps);
        $this->assertSame($auditoriasAntes, Auditoria::query()->withoutGlobalScopes()->count());
    }

    #[Test]
    public function na_producao_o_comando_nao_envia(): void
    {
        $this->empresa->update(['ambiente_emissao' => AmbienteEmissaoEnum::PRODUCAO]);

        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '6', '--enviar' => true])
            ->expectsOutputToContain('Na produção este comando só ensaia')
            ->assertFailed();

        $this->assertSame([], $this->emissor->enviadas);
    }

    #[Test]
    public function ensaio_na_producao_valida_assina_e_so_consulta(): void
    {
        $this->enviarCertificado();
        $this->empresa->update(['ambiente_emissao' => AmbienteEmissaoEnum::PRODUCAO]);

        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '6'])
            ->expectsOutputToContain('Município confirmado no Emissor Nacional')
            ->expectsOutputToContain('validada no XSD e assinada')
            ->expectsOutputToContain('o número está livre')
            ->expectsOutputToContain('Ensaio concluído, nada foi enviado')
            ->assertSuccessful();

        $this->assertSame([], $this->emissor->enviadas);
        $this->assertSame(1, $this->empresa->refresh()->proximo_numero_dps);
    }

    #[Test]
    public function ensaio_avisa_quando_o_numero_ja_gerou_nfse_em_outro_sistema(): void
    {
        $this->enviarCertificado();
        // A série 1 número 1 já tem NFS-e na Sefin (aqui, emitida pelo próprio comando).
        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '6', '--enviar' => true])->assertSuccessful();
        $this->empresa->forceFill(['ambiente_emissao' => AmbienteEmissaoEnum::PRODUCAO, 'proximo_numero_dps' => 1])->save();

        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '6'])
            ->expectsOutputToContain('Outro sistema usou esta série')
            ->assertFailed();

        $this->assertCount(1, $this->emissor->enviadas);
    }

    #[Test]
    public function comando_sem_enviar_assina_mas_nao_envia_nem_gasta_numero(): void
    {
        $this->enviarCertificado();

        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '6'])
            ->expectsOutputToContain('validada no XSD e assinada')
            ->expectsOutputToContain('Nada foi enviado')
            ->assertSuccessful();

        $this->assertSame([], $this->emissor->enviadas);
        $this->assertSame(1, $this->empresa->refresh()->proximo_numero_dps);
    }

    #[Test]
    public function comando_com_enviar_emite_e_confere_a_dps(): void
    {
        $this->enviarCertificado();

        $this->artisan('nfse:testar-emissao', [
            'empresa' => $this->empresa->id, '--percentual-simples' => '6', '--valor' => '10',
            '--tomador-documento' => '11.444.777/0001-61', '--tomador-nome' => 'CLIENTE EXEMPLO', '--enviar' => true,
        ])
            ->expectsOutputToContain('Autorizada. Chave de acesso:')
            ->expectsOutputToContain('confere com a chave recebida')
            ->assertSuccessful();

        $this->assertCount(1, $this->emissor->enviadas);
        $this->assertStringContainsString('<CNPJ>11444777000161</CNPJ>', $this->emissor->enviadas[0]);
        $this->assertStringContainsString('<vServ>10.00</vServ>', $this->emissor->enviadas[0]);
        $this->assertSame(2, $this->empresa->refresh()->proximo_numero_dps);
    }

    #[Test]
    public function comando_sem_certificado_explica_e_nao_quebra(): void
    {
        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '6'])
            ->expectsOutputToContain('não tem certificado A1 ativo')
            ->assertFailed();
    }

    #[Test]
    public function comando_exige_a_obra_em_servico_de_construcao(): void
    {
        $this->enviarCertificado();
        Atividade::query()->withoutGlobalScopes()->update(['codigo_tributacao_nacional' => '070202', 'item_lista_servico' => '07.02']);

        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '4.5', '--enviar' => true])
            ->expectsOutputToContain('exige a obra (E0370)')
            ->assertFailed();
        $this->assertSame([], $this->emissor->enviadas);

        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '4.5', '--obra-cno' => '12.345.678901/23', '--enviar' => true])
            ->assertSuccessful();
        $this->assertStringContainsString('<obra><cObra>1234567890123</cObra></obra>', $this->emissor->enviadas[0]);
        // Tentativa barrada não gasta número.
        $this->assertSame(2, $this->empresa->refresh()->proximo_numero_dps);
    }

    #[Test]
    public function comando_nao_envia_quando_o_municipio_nao_adere_ao_emissor_nacional(): void
    {
        $this->enviarCertificado();
        $this->emissor->aderenteEmissorNacional = 0;

        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id, '--percentual-simples' => '6', '--enviar' => true])
            ->expectsOutputToContain('não emite pelo Emissor Nacional')
            ->assertFailed();

        $this->assertSame([], $this->emissor->enviadas);
        $this->assertSame(1, $this->empresa->refresh()->proximo_numero_dps);
        $this->assertFalse($this->servico()->municipioEmiteNoNacional($this->empresa));
    }

    #[Test]
    public function comando_exige_o_percentual_do_simples(): void
    {
        $this->artisan('nfse:testar-emissao', ['empresa' => $this->empresa->id])
            ->expectsOutputToContain('--percentual-simples')
            ->assertFailed();
    }
}
