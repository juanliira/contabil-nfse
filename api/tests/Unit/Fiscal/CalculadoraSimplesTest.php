<?php

declare(strict_types=1);

namespace Tests\Unit\Fiscal;

use App\Enums\Empresa\AnexoSimplesEnum;
use App\Services\Fiscal\CalculadoraSimples;
use App\Services\Fiscal\Decimal;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CalculadoraSimplesTest extends TestCase
{
    private function estimar(AnexoSimplesEnum $anexo, string $rbt12, string $valor = '1000.00')
    {
        return (new CalculadoraSimples)->estimar($anexo, $rbt12, $valor, CarbonImmutable::parse('2026-11-01'));
    }

    /**
     * Contas feitas à mão com a fórmula da LC 123: (RBT12 × nominal − deduzir) ÷ RBT12.
     *
     * @return array<string, array{AnexoSimplesEnum, string, int, string, string}>
     */
    public static function casos(): array
    {
        return [
            'III sem receita: nominal da 1ª faixa' => [AnexoSimplesEnum::III, '0', 1, '6.0000', '60.00'],
            'III no teto da 1ª faixa' => [AnexoSimplesEnum::III, '180000.00', 1, '6.0000', '60.00'],
            // (180000.01 × 11,2% − 9360) ÷ 180000.01 = 6,0000...
            'III um centavo acima: 2ª faixa' => [AnexoSimplesEnum::III, '180000.01', 2, '6.0000', '60.00'],
            // (300000 × 11,2% − 9360) ÷ 300000 = 8,08%
            'III 2ª faixa' => [AnexoSimplesEnum::III, '300000.00', 2, '8.0800', '80.80'],
            // (500000 × 10,2% − 12420) ÷ 500000 = 7,716%
            'IV 3ª faixa' => [AnexoSimplesEnum::IV, '500000.00', 3, '7.7160', '77.16'],
            // (1000000 × 20,5% − 17100) ÷ 1000000 = 18,79%
            'V 4ª faixa' => [AnexoSimplesEnum::V, '1000000.00', 4, '18.7900', '187.90'],
            // (3000000 × 21% − 125640) ÷ 3000000 = 16,812%
            'III 5ª faixa' => [AnexoSimplesEnum::III, '3000000.00', 5, '16.8120', '168.12'],
        ];
    }

    #[Test]
    #[DataProvider('casos')]
    public function aliquota_efetiva_e_imposto(AnexoSimplesEnum $anexo, string $rbt12, int $faixa, string $efetiva, string $imposto): void
    {
        $e = $this->estimar($anexo, $rbt12);

        $this->assertSame($faixa, $e->faixa);
        $this->assertSame($efetiva, $e->aliquotaEfetiva);
        $this->assertSame($imposto, $e->imposto);
    }

    #[Test]
    public function partilha_da_1a_faixa_do_anexo_iii(): void
    {
        $e = $this->estimar(AnexoSimplesEnum::III, '0');

        // 6% de 1000 = 60, dividido pela repartição oficial da 1ª faixa.
        $this->assertSame(['irpj' => '2.40', 'csll' => '2.10', 'cofins' => '7.69', 'pis' => '1.67', 'cpp' => '26.04', 'iss' => '20.10'], $e->partilha);
        $this->assertSame('60.00', Decimal::arredondar(Decimal::soma(...array_values($e->partilha))));
        $this->assertFalse($e->cppForaDoDas);
        $this->assertSame('6.00', $e->percentualParaDps());
    }

    #[Test]
    public function iss_tem_teto_de_5_por_cento_na_5a_faixa(): void
    {
        $e = $this->estimar(AnexoSimplesEnum::III, '3000000.00');

        // Efetiva 16,812% > 14,92537%: ISS fixo em 5%, o resto (11,812 p.p.) vai aos federais.
        $this->assertSame('50.00', $e->partilha['iss']);
        $this->assertSame('7.11', $e->partilha['irpj']); // 11,812 × 6,02% = 0,7111 p.p.
        $this->assertSame('77.09', $e->partilha['cpp']); // 11,812 × 65,26% = 7,70851 p.p. = R$ 77,0851
    }

    #[Test]
    public function anexo_iv_avisa_que_a_cpp_fica_fora_do_das(): void
    {
        $e = $this->estimar(AnexoSimplesEnum::IV, '0');

        $this->assertTrue($e->cppForaDoDas);
        $this->assertArrayNotHasKey('cpp', $e->partilha);
        $this->assertSame('4.5000', $e->aliquotaEfetiva);
    }

    #[Test]
    public function acima_do_limite_usa_a_ultima_faixa_e_avisa(): void
    {
        $e = $this->estimar(AnexoSimplesEnum::III, '5000000.00');

        $this->assertTrue($e->acimaDoLimite);
        $this->assertSame(6, $e->faixa);
    }

    #[Test]
    public function arredondamento_comercial(): void
    {
        $this->assertSame('1.67', Decimal::arredondar('1.6680'));
        $this->assertSame('1.66', Decimal::arredondar('1.6649'));
        $this->assertSame('0.01', Decimal::arredondar('0.005'));
    }
}
