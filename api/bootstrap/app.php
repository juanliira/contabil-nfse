<?php

use App\Exceptions\BusinessException;
use App\Exceptions\Handlers\ManipuladorExcecoesApi;
use App\Exceptions\NotFoundException;
use App\Http\Middleware\ExigirDuasEtapas;
use App\Http\Middleware\ExigirReautenticacao;
use App\Http\Middleware\LimitarProxiesConfiaveis;
use App\Http\Middleware\ValidarCsrf;
use App\Http\Middleware\VerificarConta;
use App\Http\Middleware\VerificarEmailVerificado;
use App\Http\Middleware\VerificarPermissao;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(TrustProxies::class, LimitarProxiesConfiaveis::class);

        $middleware->statefulApi();
        $middleware->web(replace: [PreventRequestForgery::class => ValidarCsrf::class]);

        // Links abertos a partir do e-mail, antes de existir sessão/CSRF.
        $middleware->validateCsrfTokens(except: [
            'api/auth/verificar-email',
            'api/auth/convite',
            'api/auth/aceitar-convite',
            'api/auth/redefinir-senha',
        ]);

        $middleware->alias([
            'verificar.conta' => VerificarConta::class,
            'email.verificado' => VerificarEmailVerificado::class,
            'permissao' => VerificarPermissao::class,
            'duas.etapas' => ExigirDuasEtapas::class,
            'reautenticado' => ExigirReautenticacao::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Regra de negócio e "não encontrado" são respostas esperadas (4xx), não falhas:
        // sem log de erro com pilha (que, sem cuidado, carregaria argumentos como senhas).
        $exceptions->dontReport([BusinessException::class, NotFoundException::class]);

        // Erro de banco carrega o SQL com os valores (tomador, valor, descrição): no log, só o código.
        $exceptions->report(function (QueryException $e): void {
            Log::error('[Banco] falha na consulta', ['sqlstate' => $e->errorInfo[0] ?? (string) $e->getCode(), 'conexao' => $e->getConnectionName()]);
        })->stop();

        $exceptions->render(function (Throwable $ex, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return app(ManipuladorExcecoesApi::class)->render($request, $ex);
            }

            return null;
        });
    })->create();
