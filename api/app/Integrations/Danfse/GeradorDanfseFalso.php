<?php

declare(strict_types=1);

namespace App\Integrations\Danfse;

use App\Exceptions\Nota\DanfseIndisponivelException;

/** Para testes e ambiente sem o contêiner: um PDF mínimo, sem rede. */
final class GeradorDanfseFalso implements GeradorDanfseInterface
{
    public bool $foraDoAr = false;

    /** @var list<SituacaoDanfseEnum> */
    public array $geradas = [];

    public function gerar(string $xmlNfse, SituacaoDanfseEnum $situacao = SituacaoDanfseEnum::VALIDA): string
    {
        if ($this->foraDoAr) {
            throw new DanfseIndisponivelException;
        }
        $this->geradas[] = $situacao;

        return "%PDF-1.7\n% DANFSe falso (situação {$situacao->value})\n%%EOF";
    }
}
