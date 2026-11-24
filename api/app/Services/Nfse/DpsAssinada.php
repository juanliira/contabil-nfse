<?php

declare(strict_types=1);

namespace App\Services\Nfse;

use App\Enums\Empresa\AmbienteEmissaoEnum;
use App\Services\Certificado\CredencialCertificado;

/** DPS pronta para envio. Vive só na memória do processo que vai enviar. */
final readonly class DpsAssinada
{
    public function __construct(
        public string $id,
        public string $xml,
        public AmbienteEmissaoEnum $ambiente,
        public CredencialCertificado $credencial,
    ) {}
}
