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
use App\Jobs\Nota\EmitirNotaJob;
use Illuminate\Support\ServiceProvider;

class NfseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (!$this->app->isProduction()) {
            return;
        }

        if (config('nfse.emissor') !== 'sefin' || config('nfse.danfse.gerador') !== 'receita') {
            throw new \LogicException('Selecione o emissor Sefin e o gerador oficial de DANFSe em produção.');
        }

        $fila = config('queue.default');
        $retryAfter = config("queue.connections.{$fila}.retry_after");
        if ($retryAfter !== null && (int) $retryAfter <= EmitirNotaJob::TEMPO_LIMITE) {
            throw new \LogicException('O retry_after da fila precisa superar o timeout dos jobs fiscais.');
        }
    }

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
