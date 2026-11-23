<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use Illuminate\Console\Command;

class ApagarCertificadosSubstituidosCommand extends Command
{
    protected $signature = 'certificados:apagar-substituidos';

    protected $description = 'Apaga certificados trocados há mais de config("certificado.dias_para_apagar_substituido") dias';

    public function handle(CertificadoServiceInterface $service): int
    {
        $this->info($service->apagarSubstituidos().' certificado(s) substituído(s) apagado(s).');

        return self::SUCCESS;
    }
}
