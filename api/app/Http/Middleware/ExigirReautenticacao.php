<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponseFactory;
use App\Services\Auth\Contracts\ReautenticacaoServiceInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ação sensível: exige ter confirmado senha (e código) há poucos minutos.
 * O front lê o código, pede a confirmação e repete o pedido.
 */
class ExigirReautenticacao
{
    public function __construct(private readonly ReautenticacaoServiceInterface $reautenticacao) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->hasSession() || !$this->reautenticacao->estaRecente($request->session())) {
            return ApiResponseFactory::error(
                code: 'REAUTENTICACAO_NECESSARIA',
                mensagem: 'Confirme sua senha para continuar.',
                statusCode: Response::HTTP_FORBIDDEN,
            );
        }

        return $next($request);
    }
}
