<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\RegistrarAcesso;
use App\Models\Conta;
use App\Support\Tenancy\ContextoConta;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ContextoConta::class);
    }

    public function boot(): void
    {
        // Conta resolvida pelo middleware `verificar.conta`.
        Request::macro('conta', function (): ?Conta {
            /** @var Request $this */
            return $this->attributes->get('contaResolvida');
        });

        // Registros de acesso (login, falha, logout) para a guarda legal.
        Event::subscribe(RegistrarAcesso::class);

        // Teto geral por usuário (ou IP, sem sessão): contém robôs e scripts sem atrapalhar
        // o uso normal. As rotas públicas de auth têm limite próprio, bem menor.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute((int) config('auth.api_requisicoes_por_minuto', 300))
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    }
}
