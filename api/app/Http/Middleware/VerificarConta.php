<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Conta\StatusContaEnum;
use App\Exceptions\Conta\ContaNaoEncontradaException;
use App\Http\Responses\ApiResponseFactory;
use App\Models\User;
use App\Repositories\Conta\Contracts\ContaRepositoryInterface;
use App\Support\Tenancy\ContextoConta;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolve `{contaExternalId}` da rota, confere o acesso e fixa a conta no
 * contexto (global scope + team do Spatie) durante a requisição.
 */
class VerificarConta
{
    public function __construct(
        private readonly ContaRepositoryInterface $contaRepository,
        private readonly ContextoConta $contexto,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $autenticado = $request->user();

        if ($autenticado === null) {
            return ApiResponseFactory::unauthorized();
        }

        try {
            $conta = $this->contaRepository->buscarPorExternalId((string) $request->route('contaExternalId'));
        } catch (ContaNaoEncontradaException) {
            // Mesmo 403 para conta inexistente e alheia: não vaza existência.
            return ApiResponseFactory::forbidden('Você não tem acesso a esta conta.');
        }

        if ($autenticado instanceof User) {
            if ($autenticado->conta_id !== $conta->id) {
                return ApiResponseFactory::forbidden('Você não tem acesso a esta conta.');
            }

            if (!$autenticado->estaAtivo()) {
                return ApiResponseFactory::error(
                    code: 'USUARIO_INATIVO',
                    mensagem: 'Seu acesso a esta conta está desativado.',
                    statusCode: Response::HTTP_FORBIDDEN,
                );
            }
        }

        if ($conta->status !== StatusContaEnum::ATIVA) {
            return ApiResponseFactory::error(
                code: 'CONTA_SUSPENSA',
                mensagem: 'Esta conta está suspensa.',
                statusCode: Response::HTTP_FORBIDDEN,
            );
        }

        $this->contexto->definir($conta);
        $request->attributes->set('contaResolvida', $conta);

        if ($autenticado instanceof User) {
            $autenticado->unsetRelation('roles')->unsetRelation('permissions');
        }

        try {
            return $next($request);
        } finally {
            $this->contexto->limpar();
        }
    }
}
