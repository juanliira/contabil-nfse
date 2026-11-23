<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponseFactory;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quem é do escritório só entra nas rotas da conta com duas etapas ativas
 * (ESPECIFICACAO §4.1). O front lê o código e leva para a configuração.
 */
class ExigirDuasEtapas
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario instanceof User && $usuario->precisaConfigurarDuasEtapas()) {
            return ApiResponseFactory::error(
                code: 'DUAS_ETAPAS_OBRIGATORIA',
                mensagem: 'Ative a verificação em duas etapas para continuar.',
                statusCode: Response::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
