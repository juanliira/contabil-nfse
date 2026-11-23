<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Certificado\Contracts\CertificadoServiceInterface;
use Illuminate\Console\Command;

/**
 * Troca da chave mestra: coloque a nova em CERTIFICADO_CHAVE_MESTRA, a antiga em
 * CERTIFICADO_CHAVE_MESTRA_ANTERIOR, rode este comando e depois apague a antiga.
 * Só as chaves de dados são recifradas; os arquivos no bucket não mudam.
 */
class RecifrarCertificadosCommand extends Command
{
    protected $signature = 'certificados:recifrar {--confirmar : Não perguntar (backup feito e chaves definidas)}';

    protected $description = 'Recifra as chaves dos certificados com a chave mestra nova';

    public function handle(CertificadoServiceInterface $service): int
    {
        if (!$this->option('confirmar') && !$this->confirm('Já fez backup do banco e definiu a chave nova e a anterior?')) {
            return self::FAILURE;
        }

        $this->info($service->recifrarComChaveNova().' certificado(s) recifrado(s).');

        return self::SUCCESS;
    }
}
