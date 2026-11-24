<?php

declare(strict_types=1);

namespace App\Integrations\Nfse;

final readonly class ConsultaDps
{
    public function __construct(
        public SituacaoConsultaDpsEnum $situacao,
        public ?string $chaveAcesso = null,
    ) {}
}
