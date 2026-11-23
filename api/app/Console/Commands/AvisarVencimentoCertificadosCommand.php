<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use Illuminate\Console\Command;

class AvisarVencimentoCertificadosCommand extends Command
{
    protected $signature = 'certificados:avisar-vencimento';

    protected $description = 'Avisa por e-mail os certificados A1 que vencem em 30, 15, 7 dias ou hoje (uma vez por marco)';

    public function handle(CertificadoServiceInterface $service): int
    {
        $this->info($service->avisarVencimentos().' certificado(s) avisado(s).');

        return self::SUCCESS;
    }
}
