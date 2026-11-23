<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Dinheiro;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DinheiroTest extends TestCase
{
    #[Test]
    public function divide_em_centavos_exatos_com_a_sobra_na_primeira(): void
    {
        $this->assertSame(['3333.34', '3333.33', '3333.33'], Dinheiro::dividir('10000', 3));
        $this->assertSame(['7500.00', '7500.00'], Dinheiro::dividir('15000.00', 2));
        $this->assertSame(['0.04', '0.03', '0.03'], Dinheiro::dividir('0.10', 3));

        $soma = array_sum(array_map(fn ($v) => Dinheiro::paraCentavos($v), Dinheiro::dividir('9999.99', 7)));
        $this->assertSame(999999, $soma);
    }

    #[Test]
    public function converte_entre_decimal_e_centavos_sem_float(): void
    {
        $this->assertSame(1500050, Dinheiro::paraCentavos('15000.5'));
        $this->assertSame('15000.50', Dinheiro::deCentavos(1500050));
        $this->assertSame('-200.05', Dinheiro::deCentavos(-20005));
        $this->assertSame('0.00', Dinheiro::normalizar('0'));
    }
}
