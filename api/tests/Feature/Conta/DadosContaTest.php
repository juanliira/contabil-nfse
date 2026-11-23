<?php

declare(strict_types=1);

namespace Tests\Feature\Conta;

use App\Enums\Permissao\PapelEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaContas;
use Tests\TestCase;

class DadosContaTest extends TestCase
{
    use CriaContas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'nome' => 'Conecta Contabilidade',
            'cnpj' => '11.222.333/0001-81',
            'email' => 'Contato@Conecta.example',
            'telefone' => '(83) 3333-4444',
        ], $extra);
    }

    #[Test]
    public function dono_atualiza_dados_do_escritorio_normalizando_campos(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($dono);

        $this->patchJson($this->urlConta($dono->conta), $this->payload())
            ->assertOk()
            ->assertJsonPath('payload.nome', 'Conecta Contabilidade')
            ->assertJsonPath('payload.cnpj', '11222333000181')
            ->assertJsonPath('payload.email', 'contato@conecta.example')
            ->assertJsonPath('payload.telefone', '8333334444');
    }

    #[Test]
    public function recusa_cnpj_invalido(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($dono);

        $this->patchJson($this->urlConta($dono->conta), $this->payload(['cnpj' => '11.222.333/0001-82']))
            ->assertStatus(422)
            ->assertJsonPath('erro.codigo', 'ERRO_VALIDACAO')
            ->assertJsonValidationErrors(['cnpj'], 'erro.detalhes');
    }

    #[Test]
    public function equipe_e_cliente_nao_alteram_o_escritorio(): void
    {
        $equipe = $this->criarUsuario(PapelEnum::EQUIPE);
        $cliente = $this->criarUsuario(PapelEnum::CLIENTE, $equipe->conta);

        foreach ([$equipe, $cliente] as $usuario) {
            Sanctum::actingAs($usuario);
            $this->patchJson($this->urlConta($equipe->conta), $this->payload())->assertForbidden();
            $this->getJson($this->urlConta($equipe->conta))->assertOk();
        }
    }

    #[Test]
    public function logo_e_reduzido_salvo_no_bucket_privado_e_lido_so_por_url_assinada(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($dono);

        $resposta = $this->post($this->urlConta($dono->conta, '/logo'), [
            'logo' => UploadedFile::fake()->image('logo.png', 1800, 900),
        ], ['Accept' => 'application/json'])->assertOk();

        $caminho = $dono->conta->refresh()->logo_caminho;
        $this->assertStringStartsWith("contas/{$dono->conta->id}/logo/", $caminho);
        Storage::disk('s3')->assertExists($caminho);

        [$largura] = getimagesizefromstring(Storage::disk('s3')->get($caminho));
        $this->assertSame(600, $largura);

        $url = (string) $resposta->json('payload.logoUrl');
        $this->assertStringContainsString('signature=', $url);
        $this->get($url)->assertOk();

        // Sem a assinatura, o mesmo arquivo não sai.
        $this->get('/api/midia/'.$caminho)->assertForbidden();
    }

    #[Test]
    public function trocar_e_remover_logo_apaga_o_arquivo_anterior(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($dono);

        $this->post($this->urlConta($dono->conta, '/logo'), ['logo' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])->assertOk();
        $primeiro = $dono->conta->refresh()->logo_caminho;

        $this->post($this->urlConta($dono->conta, '/logo'), ['logo' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('s3')->assertMissing($primeiro);

        $segundo = $dono->conta->refresh()->logo_caminho;
        $this->deleteJson($this->urlConta($dono->conta, '/logo'))->assertOk()->assertJsonPath('payload.logoUrl', null);
        Storage::disk('s3')->assertMissing($segundo);
    }

    #[Test]
    public function recusa_arquivo_que_nao_e_imagem_mesmo_com_extensao_de_imagem(): void
    {
        $dono = $this->criarUsuario(PapelEnum::DONO);
        Sanctum::actingAs($dono);

        // Arquivo real (não fake): o tipo é detectado pelo conteúdo, como num upload de verdade.
        $caminho = tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($caminho, '<?php echo "oi";');
        $falso = new UploadedFile($caminho, 'logo.png', 'image/png', null, true);

        $this->post($this->urlConta($dono->conta, '/logo'), ['logo' => $falso], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['logo'], 'erro.detalhes');
    }

    #[Test]
    public function nao_altera_logo_de_outra_conta(): void
    {
        $donoA = $this->criarUsuario(PapelEnum::DONO);
        $contaB = $this->criarUsuario(PapelEnum::DONO)->conta;
        Sanctum::actingAs($donoA);

        $this->post($this->urlConta($contaB, '/logo'), ['logo' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])
            ->assertForbidden();
        $this->assertNull($contaB->refresh()->logo_caminho);
    }
}
