<?php

declare(strict_types=1);

namespace Tests\Unit\Nfse;

use App\Enums\Nota\StatusNotaEnum as S;
use App\Services\Nfse\LeitorXmlNfse;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StatusNotaTest extends TestCase
{
    #[Test]
    public function transicoes_da_especificacao(): void
    {
        $this->assertTrue(S::PROCESSANDO->podeIrPara(S::INCERTA));
        $this->assertTrue(S::INCERTA->podeIrPara(S::PROCESSANDO));
        $this->assertTrue(S::AUTORIZADA->podeIrPara(S::CANCELADA));
        // Rejeitada e cancelada são fim de linha; incerta nunca vira autorizada sem passar pela consulta.
        $this->assertSame([], S::REJEITADA->proximos());
        $this->assertSame([], S::CANCELADA->proximos());
        $this->assertFalse(S::AUTORIZADA->podeIrPara(S::PROCESSANDO));
        $this->assertFalse(S::PROCESSANDO->podeIrPara(S::CANCELADA));
    }

    #[Test]
    public function leitor_extrai_numero_e_valor_liquido(): void
    {
        $xml = '<NFSe xmlns="http://www.sped.fazenda.gov.br/nfse"><infNFSe Id="NFS1"><nNFSe>42</nNFSe><valores><vLiq>1410.00</vLiq></valores></infNFSe></NFSe>';

        $this->assertSame(['numero' => '42', 'valorLiquido' => '1410.00'], (new LeitorXmlNfse)->ler($xml));
        $this->assertSame(['numero' => null, 'valorLiquido' => null], (new LeitorXmlNfse)->ler('não é xml'));
    }
}
