<?php

declare(strict_types=1);

namespace Tests\Feature\Nota;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Enums\Permissao\PapelEnum;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Models\User;
use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CriaCertificados;
use Tests\Concerns\CriaContas;
use Tests\Concerns\CriaEmpresas;
use Tests\TestCase;

/** A13: CNPJ alfanumérico no cadastro, no certificado e na emissão. */
class CnpjAlfanumericoTest extends TestCase
{
    use CriaCertificados, CriaContas, CriaEmpresas, RefreshDatabase;

    /** Exemplo oficial da Receita: 12.ABC.345/01DE-35. */
    private const string CNPJ_EMPRESA = '12ABC34501DE35';

    private const string CNPJ_TOMADOR = 'AB12CD34000184';

    private User $dono;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $this->dono = $this->criarUsuario(PapelEnum::DONO);
    }

    private function empresaPronta(string $cnpj): void
    {
        $this->empresa = $this->criarEmpresa($this->dono, ['cnpj' => $cnpj]);
        Atividade::query()->create([
            'conta_id' => $this->empresa->conta_id, 'empresa_id' => $this->empresa->id,
            'codigo_tributacao_nacional' => '010401', 'item_lista_servico' => '01.04', 'descricao' => 'Desenvolvimento de software', 'padrao' => true,
        ]);
        app(CertificadoServiceInterface::class)->enviar($this->dono, $this->empresa, $this->arquivoPfx($this->gerarPfx($cnpj, 'senha-a1')), 'senha-a1');
    }

    private function emitirPara(string $documento)
    {
        $this->actingAs($this->dono);

        return $this->postJson($this->urlEmpresa($this->empresa, '/notas'), [
            'referencia' => (string) Str::uuid(),
            'tomador' => ['documento' => $documento, 'nome' => 'TOMADOR ALFANUMERICO LTDA'],
            'valor' => '100.00',
            'descricao' => 'Serviço de teste',
            'municipioPrestacaoIbge' => '3550308',
        ]);
    }

    #[Test]
    public function cadastra_empresa_com_cnpj_alfanumerico_mascarado_e_em_minusculas(): void
    {
        Sanctum::actingAs($this->dono);

        $this->postJson($this->urlConta($this->dono->conta, '/empresas'), [
            'cnpj' => '12.abc.345/01de-35', 'razaoSocial' => 'NOVA EMPRESA LTDA', 'inscricaoMunicipal' => '1234567',
            'municipioIbge' => '3550308', 'municipioNome' => 'São Paulo', 'uf' => 'SP', 'anexoSimples' => 'III',
        ])->assertCreated()->assertJsonPath('payload.cnpj', self::CNPJ_EMPRESA);

        $this->postJson($this->urlConta($this->dono->conta, '/empresas'), [
            'cnpj' => '12.ABC.345/01DE-36', 'razaoSocial' => 'DV ERRADO LTDA',
            'municipioIbge' => '3550308', 'municipioNome' => 'São Paulo', 'uf' => 'SP',
        ])->assertStatus(422)->assertJsonValidationErrors('cnpj', 'erro.detalhes');
    }

    #[Test]
    public function certificado_com_cnpj_alfanumerico_no_cn_e_aceito(): void
    {
        $this->empresaPronta(self::CNPJ_EMPRESA);

        $this->assertTrue($this->empresa->certificadoAtivo()->exists());
        $this->assertSame(self::CNPJ_EMPRESA, $this->empresa->certificadoAtivo()->first()->cnpj_titular);
    }

    #[Test]
    public function na_producao_restrita_emite_para_tomador_com_cnpj_alfanumerico(): void
    {
        $this->empresaPronta('11222333000181');

        $this->emitirPara('ab.12c.d34/0001-84')->assertCreated();

        $enviadas = app(EmissorNfseInterface::class)->enviadas;
        $this->assertCount(1, $enviadas);
        $this->assertStringContainsString('<CNPJ>'.self::CNPJ_TOMADOR.'</CNPJ>', $enviadas[0]);
    }

    #[Test]
    public function na_producao_recusa_antes_de_gastar_numero_enquanto_o_esquema_nao_aceita_letras(): void
    {
        $this->empresaPronta('11222333000181');
        $this->empresa->update(['ambiente_emissao' => AmbienteEmissaoEnum::PRODUCAO]);

        $this->emitirPara(self::CNPJ_TOMADOR)
            ->assertStatus(422)
            ->assertJsonPath('erro.mensagem', 'A Receita ainda não aceita CNPJ com letras neste ambiente de emissão. A nota não foi emitida.');

        $this->assertSame(1, $this->empresa->refresh()->proximo_numero_dps);
        $this->assertSame([], app(EmissorNfseInterface::class)->enviadas);
    }
}
