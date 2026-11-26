<?php

declare(strict_types=1);

namespace Tests\Feature\Empresa;

use App\Enums\Permissao\PapelEnum;
use App\Mail\CertificadoVencendoMail;
use App\Models\Auditoria;
use App\Models\Certificado;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaCertificados;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

class CertificadoTest extends TestCase
{
    use CriaCertificados, CriaContas, CriaEmpresas, RefreshDatabase;

    private const string CNPJ = '11222333000181';

    private const string SENHA = 'S3nha-Do-A1-#2026';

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
        $this->empresa = $this->criarEmpresa($this->dono, ['cnpj' => self::CNPJ], cliente: $this->cliente);
    }

    private function enviar(string $pfx, string $senha = self::SENHA, bool $confirmado = true)
    {
        // Enviar e trocar o A1 pedem confirmação recente (§4.1); entrar há pouco conta.
        if ($confirmado) {
            $this->withSession(['reautenticado_em' => now()->getTimestamp()]);
        }

        return $this->post($this->urlEmpresa($this->empresa, '/certificado'), [
            'arquivo' => $this->arquivoPfx($pfx),
            'senha' => $senha,
        ], ['Accept' => 'application/json']);
    }

    private function reautenticado(): void
    {
        $this->withSession(['reautenticado_em' => now()->getTimestamp(), 'reautenticado_explicito_em' => now()->getTimestamp()]);
    }

    #[Test]
    public function so_o_escritorio_envia_o_certificado_e_o_cliente_ve_so_metadados(): void
    {
        // D12: o certificado é responsabilidade do escritório.
        Sanctum::actingAs($this->cliente);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertForbidden();

        $equipe = $this->criarUsuario(PapelEnum::EQUIPE, $this->dono->conta);
        Sanctum::actingAs($equipe);
        $resposta = $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))
            ->assertCreated()
            ->assertJsonPath('payload.cnpjTitular', self::CNPJ)
            ->assertJsonPath('payload.titular', 'EMPRESA TESTE')
            ->assertJsonPath('payload.vencido', false);

        $this->assertStringNotContainsString(self::SENHA, $resposta->getContent());
        Sanctum::actingAs($this->cliente);
        $this->getJson($this->urlEmpresa($this->empresa))
            ->assertOk()
            ->assertJsonPath('payload.certificado.cnpjTitular', self::CNPJ)
            ->assertJsonMissingPath('payload.certificado.senha');
    }

    #[Test]
    public function trocar_o_certificado_sem_confirmacao_recente_e_recusado_e_o_atual_continua(): void
    {
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertCreated();
        $atual = Certificado::query()->withoutGlobalScopes()->where('empresa_id', $this->empresa->id)->sole();

        // Confirmação de uma hora atrás já venceu: a sessão aberta não basta para trocar o A1.
        $this->withSession(['reautenticado_em' => now()->subHour()->getTimestamp()]);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA), confirmado: false)
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'REAUTENTICACAO_NECESSARIA');

        $this->assertSame(1, Certificado::query()->withoutGlobalScopes()->where('empresa_id', $this->empresa->id)->count());
        $this->assertTrue($atual->fresh()->ativo);
    }

    #[Test]
    public function aceita_pfx_com_cifra_antiga_e_cnpj_so_no_campo_do_icp_brasil(): void
    {
        Sanctum::actingAs($this->dono);

        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA, formato: 'legado'))->assertCreated();
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA, formato: 'so_oid'))->assertCreated()->assertJsonPath('payload.cnpjTitular', self::CNPJ);
    }

    #[Test]
    public function recusa_senha_errada_outro_cnpj_vencido_e_arquivo_que_nao_e_certificado(): void
    {
        Sanctum::actingAs($this->dono);

        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA), 'senha-errada')
            ->assertStatus(422)->assertJsonPath('erro.codigo', 'CERTIFICADO_INVALIDO')
            ->assertJsonPath('erro.mensagem', 'Senha do certificado incorreta. Confira maiúsculas, minúsculas e espaços no começo ou no fim.');
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA, formato: 'legado'), 'senha-errada')
            ->assertStatus(422)->assertJsonPath('erro.mensagem', 'Senha do certificado incorreta. Confira maiúsculas, minúsculas e espaços no começo ou no fim.');
        $this->enviar($this->gerarPfx('99888777000155', self::SENHA))
            ->assertStatus(422)->assertJsonPath('erro.mensagem', 'O certificado não é desta empresa: o CNPJ do titular é diferente.');
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA, diasValidade: 10, diasInicio: -20))
            ->assertStatus(422)->assertJsonPath('erro.mensagem', 'O certificado está vencido.');
        $this->enviar('isto não é um pfx')->assertStatus(422)
            ->assertJsonPath('erro.mensagem', 'O arquivo não é um certificado A1 válido (.pfx ou .p12). Confira se não é o arquivo .cer ou um certificado A3.');

        $this->assertSame(0, Certificado::query()->count());
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    #[Test]
    public function arquivo_e_senha_ficam_cifrados_no_bucket_no_banco_e_fora_de_log_e_auditoria(): void
    {
        // Quem envia é o escritório (D12).
        $logs = [];
        $niveis = [];
        Event::listen(MessageLogged::class, function (MessageLogged $m) use (&$logs, &$niveis): void {
            $niveis[] = $m->level;
            $excecao = $m->context['exception'] ?? null;
            // A pilha da exceção também conta: era por ela que a senha escapava (argumentos das funções).
            $logs[] = $m->message.json_encode($m->context).($excecao instanceof \Throwable ? (string) $excecao : '');
        });
        Sanctum::actingAs($this->dono);
        $pfx = $this->gerarPfx(self::CNPJ, self::SENHA);

        $this->enviar($pfx)->assertCreated();
        $this->enviar($pfx, 'errada')->assertStatus(422);

        $arquivos = Storage::disk('s3')->allFiles();
        $this->assertCount(1, $arquivos);
        $this->assertStringStartsWith("contas/{$this->empresa->conta_id}/empresas/{$this->empresa->id}/certificados/", $arquivos[0]);
        $guardado = Storage::disk('s3')->get($arquivos[0]);
        $this->assertNotSame($pfx, $guardado);
        $this->assertStringNotContainsString(substr($pfx, 100, 64), $guardado);

        $linha = json_encode(DB::table('certificados')->first());
        $this->assertStringNotContainsString(self::SENHA, $linha);
        $this->assertStringNotContainsString(self::SENHA, Auditoria::query()->withoutGlobalScopes()->get()->toJson());
        $this->assertStringNotContainsString('senha_cifrada', Auditoria::query()->withoutGlobalScopes()->get()->toJson());
        $this->assertStringNotContainsString(self::SENHA, implode("\n", $logs));
        $this->assertStringNotContainsString('errada', implode("\n", $logs));
        // Senha errada é resposta esperada (422), não falha do sistema: nada de log de erro.
        $this->assertNotContains('error', $niveis);
    }

    #[Test]
    public function a_cifra_usa_a_chave_mestra_propria_e_nao_o_app_key(): void
    {
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertCreated();

        // Com outra chave mestra, nada se abre (nem com o APP_KEY de sempre).
        config(['certificado.chave_mestra' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->reautenticado();
        $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))->assertStatus(500);
    }

    #[Test]
    public function revelar_senha_exige_reautenticacao_e_fica_na_auditoria(): void
    {
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertCreated();

        $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))
            ->assertForbidden()
            ->assertJsonPath('erro.codigo', 'REAUTENTICACAO_NECESSARIA');

        // Ter acabado de entrar não basta para o certificado: precisa confirmar de propósito.
        $this->withSession(['reautenticado_em' => now()->getTimestamp()]);
        $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))->assertForbidden();

        $this->reautenticado();
        $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('payload.senha', self::SENHA);

        $registro = Auditoria::query()->withoutGlobalScopes()->where('event', 'certificado_senha_revelada')->sole();
        $this->assertSame($this->dono->id, $registro->user_id);
        $this->assertSame($this->dono->conta_id, $registro->conta_id);
    }

    #[Test]
    public function baixar_devolve_o_pfx_original_e_fica_na_auditoria(): void
    {
        Sanctum::actingAs($this->dono);
        $pfx = $this->gerarPfx(self::CNPJ, self::SENHA);
        $this->enviar($pfx)->assertCreated();

        $this->get($this->urlEmpresa($this->empresa, '/certificado/arquivo'), ['Accept' => 'application/json'])->assertForbidden();

        $this->reautenticado();
        $resposta = $this->get($this->urlEmpresa($this->empresa, '/certificado/arquivo'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/x-pkcs12')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame($pfx, $resposta->getContent());
        $this->assertTrue(Auditoria::query()->withoutGlobalScopes()->where('event', 'certificado_baixado')->exists());
    }

    #[Test]
    public function limite_de_dez_revelacoes_por_hora_por_pessoa(): void
    {
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertCreated();
        $this->reautenticado();

        foreach (range(1, 10) as $ignorado) {
            $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))->assertOk();
        }
        $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))
            ->assertStatus(429)
            ->assertJsonPath('erro.codigo', 'LIMITE_REVELACAO_CERTIFICADO');
    }

    #[Test]
    public function cliente_de_outra_empresa_nao_acessa_o_certificado(): void
    {
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertCreated();

        $outroCliente = $this->criarUsuario(PapelEnum::CLIENTE, $this->dono->conta);
        Sanctum::actingAs($outroCliente);
        $this->reautenticado();

        $this->getJson($this->urlEmpresa($this->empresa, '/certificado'))->assertNotFound();
        $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))->assertNotFound();
        $this->get($this->urlEmpresa($this->empresa, '/certificado/arquivo'), ['Accept' => 'application/json'])->assertNotFound();
    }

    #[Test]
    public function cliente_vinculado_acessa_a_senha_e_o_arquivo_so_apos_reautenticar(): void
    {
        Sanctum::actingAs($this->dono);
        $pfx = $this->gerarPfx(self::CNPJ, self::SENHA);
        $this->enviar($pfx)->assertCreated();

        Sanctum::actingAs($this->cliente);
        $this->getJson($this->urlEmpresa($this->empresa, '/certificado'))->assertOk()->assertJsonMissingPath('payload.senha');
        $senha = $this->urlEmpresa($this->empresa, '/certificado/revelar-senha');
        $arquivo = $this->urlEmpresa($this->empresa, '/certificado/arquivo');
        $this->postJson($senha)->assertForbidden()->assertJsonPath('erro.codigo', 'REAUTENTICACAO_NECESSARIA');
        $this->getJson($arquivo)->assertForbidden()->assertJsonPath('erro.codigo', 'REAUTENTICACAO_NECESSARIA');

        $this->reautenticado();
        $this->postJson($senha)->assertOk()->assertJsonPath('payload.senha', self::SENHA);
        $resposta = $this->get($arquivo)->assertOk()
            ->assertHeader('Content-Type', 'application/x-pkcs12')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertSame($pfx, $resposta->getContent());
        $this->assertDatabaseHas('audits', ['event' => 'certificado_senha_revelada', 'user_id' => $this->cliente->id]);
        $this->assertDatabaseHas('audits', ['event' => 'certificado_baixado', 'user_id' => $this->cliente->id]);
    }

    #[Test]
    public function trocar_certificado_desativa_o_anterior_e_o_prazo_apaga_o_arquivo_velho(): void
    {
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertCreated();
        $this->enviar($this->gerarPfx(self::CNPJ, 'nova-senha'), 'nova-senha')->assertCreated();

        $this->assertSame(1, Certificado::query()->where('ativo', true)->count());
        $anterior = Certificado::query()->where('ativo', false)->sole();
        $this->assertNotNull($anterior->substituido_em);
        $this->assertCount(2, Storage::disk('s3')->allFiles());

        $this->travel(31)->days();
        $this->artisan('certificados:apagar-substituidos')->assertSuccessful();

        $this->assertSame(1, Certificado::query()->count());
        $this->assertCount(1, Storage::disk('s3')->allFiles());
    }

    #[Test]
    public function avisa_vencimento_uma_vez_por_marco_ao_cliente_e_ao_dono(): void
    {
        Mail::fake();
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA, diasValidade: 20))->assertCreated();

        $this->artisan('certificados:avisar-vencimento')->assertSuccessful();
        Mail::assertQueued(CertificadoVencendoMail::class, 2);
        Mail::assertQueued(CertificadoVencendoMail::class, fn ($m) => $m->hasTo($this->cliente->email) && $m->dias === 20);
        Mail::assertQueued(CertificadoVencendoMail::class, fn ($m) => $m->hasTo($this->dono->email));

        // Rodar de novo no mesmo marco não repete; o próximo marco (15) avisa de novo.
        $this->artisan('certificados:avisar-vencimento')->assertSuccessful();
        Mail::assertQueued(CertificadoVencendoMail::class, 2);

        $this->travel(6)->days();
        $this->artisan('certificados:avisar-vencimento')->assertSuccessful();
        Mail::assertQueued(CertificadoVencendoMail::class, 4);
    }

    #[Test]
    public function troca_da_chave_mestra_recifra_e_a_senha_continua_legivel(): void
    {
        Sanctum::actingAs($this->dono);
        $this->enviar($this->gerarPfx(self::CNPJ, self::SENHA))->assertCreated();

        config([
            'certificado.chave_mestra_anterior' => config('certificado.chave_mestra'),
            'certificado.chave_mestra' => 'base64:'.base64_encode(random_bytes(32)),
        ]);
        $this->artisan('certificados:recifrar', ['--confirmar' => true])->assertSuccessful();

        config(['certificado.chave_mestra_anterior' => null]);
        $this->reautenticado();
        $this->postJson($this->urlEmpresa($this->empresa, '/certificado/revelar-senha'))->assertOk()->assertJsonPath('payload.senha', self::SENHA);
    }
}
