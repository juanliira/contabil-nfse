<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Assinatura\AssinadorXmlInterface;
use App\Integrations\Assinatura\XmlSecAssinador;
use App\Integrations\Nfse\EmissorNfseFalso;
use App\Integrations\Nfse\EmissorNfseInterface;
use App\Integrations\Nfse\SefinNacional\SefinNacionalEmissor;
use Illuminate\Support\ServiceProvider;

class NfseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AssinadorXmlInterface::class, fn (): AssinadorXmlInterface => new XmlSecAssinador(
            (string) config('nfse.assinatura.algoritmo', 'sha256'),
        ));

        // "falso" no .env local e nos testes: nada sai para a Sefin.
        $this->app->singleton(EmissorNfseInterface::class, fn (): EmissorNfseInterface => match (config('nfse.emissor')) {
            'falso' => new EmissorNfseFalso,
            default => new SefinNacionalEmissor,
        });
    }
}
