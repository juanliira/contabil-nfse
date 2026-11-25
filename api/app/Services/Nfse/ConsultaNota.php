<?php

declare(strict_types=1);

namespace App\Services\Nfse;

use App\Integrations\Nfse\ResultadoEmissao;
use App\Integrations\Nfse\SituacaoConsultaDpsEnum;

/** O que a Sefin sabe de uma DPS: gerou nota (com o resultado), não existe ou sem resposta. */
final readonly class ConsultaNota
{
    public function __construct(
        public SituacaoConsultaDpsEnum $situacao,
        public ?ResultadoEmissao $resultado = null,
    ) {}
}
