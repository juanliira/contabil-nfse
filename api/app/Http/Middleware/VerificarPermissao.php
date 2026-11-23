<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponseFactory;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate de permissão das rotas de conta.
 *
 * A lista de argumentos é **OR**: `permissao:a,b` passa com `a` ou com `b`. Para
 * exigir as duas, empilhe duas instâncias do middleware na rota — cada uma roda
 * e ambas precisam passar.
 */
class VerificarPermissao
{
    public function handle(Request $request, Closure $next, string ...$permissoes): Response
    {
        $usuario = $request->user();

        $temPermissao = ($usuario instanceof User)
            && collect($permissoes)->contains(fn (string $p) => $usuario->hasPermissionTo($p));

        if (!$temPermissao) {
            return ApiResponseFactory::forbidden(
                mensagem: 'Você não tem permissão para realizar esta ação.'
            );
        }

        return $next($request);
    }
}
