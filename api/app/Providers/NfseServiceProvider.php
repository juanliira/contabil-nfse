<?php

declare(strict_types=1);

namespace App\Providers;

use App\Integrations\Assinatura\AssinadorXmlInterface;
use App\Integrations\Assinatura\XmlSecAssinador;
use App\Integrations\Danfse\GeradorDanfseFalso;
use App\Integrations\Danfse\GeradorDanfseInterface;
use App\Integrations\Danfse\GeradorDanfseReceita;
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

        $this->app->singleton(GeradorDanfseInterface::class, fn (): GeradorDanfseInterface => match (config('nfse.danfse.gerador')) {
            'falso' => new GeradorDanfseFalso,
            default => new GeradorDanfseReceita((string) config('nfse.danfse.url'), (int) config('nfse.danfse.tempo_limite_segundos', 20)),
        });

        // "falso" no .env local e nos testes: nada sai para a Sefin.
        $this->app->singleton(EmissorNfseInterface::class, fn (): EmissorNfseInterface => match (config('nfse.emissor')) {
            'falso' => new EmissorNfseFalso,
            default => new SefinNacionalEmissor,
        });
    }
}
