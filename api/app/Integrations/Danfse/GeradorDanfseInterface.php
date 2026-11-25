<?php

declare(strict_types=1);

namespace App\Integrations\Danfse;

use App\Exceptions\Nota\DanfseIndisponivelException;

/** Gera o PDF (DANFSe) a partir do XML da NFS-e autorizada (ESPECIFICACAO D17). */
interface GeradorDanfseInterface
{
    /**
     * @return string conteúdo do PDF
     *
     * @throws DanfseIndisponivelException
     */
    public function gerar(string $xmlNfse, SituacaoDanfseEnum $situacao = SituacaoDanfseEnum::VALIDA): string;
}
