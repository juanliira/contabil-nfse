<?php

namespace App\Exceptions\Handlers;

use App\Http\Responses\ApiResponseFactory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ManipuladorExcecoesApi extends ExceptionHandler
{
    private const string MENSAGEM_LIMITE_REQUISICOES = 'Muitas tentativas. Tente novamente em instantes.';

    public function render($request, Throwable $e): JsonResponse
    {
        if ($e instanceof ValidationException) {
            return $this->lidarComErrosValidacao($e);
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponseFactory::unauthorized();
        }

        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() === Response::HTTP_TOO_MANY_REQUESTS) {
            return $this->lidarComLimiteRequisicoes($e);
        }

        $statusCode = method_exists($e, 'getStatusCode')
            ? $e->getStatusCode()
            : Response::HTTP_INTERNAL_SERVER_ERROR;

        $internalErrorCode = method_exists($e, 'getInternalErrorCode')
            ? $e->getInternalErrorCode()
            : 'ERRO_'.$statusCode;

        // A mensagem de erro de banco traz o SQL com os valores: nunca vai para log nem resposta.
        $mensagem = $e instanceof QueryException
            ? 'Falha no banco de dados (SQLSTATE '.($e->errorInfo[0] ?? $e->getCode()).').'
            : ($e->getMessage() ?: 'Um erro inesperado ocorreu');

        // Erro de domínio (4xx) é esperado; só 5xx vira log de erro.
        $nivel = $statusCode >= 500 ? 'error' : 'info';
        Log::log($nivel, '[ManipuladorExcecoesApi] Exceção tratada', [
            'erro' => $mensagem,
            'statusCode' => $statusCode,
            'internalErrorCode' => $internalErrorCode,
            'excecao' => $e::class,
        ]);

        // Em produção, nunca devolver a mensagem crua de um erro inesperado.
        if ($statusCode >= 500 && !config('app.debug')) {
            $mensagem = 'Erro interno do servidor';
        }

        $resposta = ApiResponseFactory::error(
            code: $internalErrorCode,
            mensagem: $mensagem,
            statusCode: $statusCode,
        );

        return $this->comCabecalhosDaExcecao($resposta, $e);
    }

    /**
     * Limite de requisições é esperado: loga como warning e devolve os
     * cabeçalhos da exceção (Retry-After, X-RateLimit-*).
     */
    private function lidarComLimiteRequisicoes(HttpExceptionInterface $e): JsonResponse
    {
        $cabecalhos = $e->getHeaders();
        $internalErrorCode = 'ERRO_'.Response::HTTP_TOO_MANY_REQUESTS;

        Log::warning('[ManipuladorExcecoesApi] Limite de requisições excedido.', [
            'statusCode' => Response::HTTP_TOO_MANY_REQUESTS,
            'internalErrorCode' => $internalErrorCode,
            'retryAfter' => $cabecalhos['Retry-After'] ?? null,
        ]);

        $resposta = ApiResponseFactory::error(
            code: $internalErrorCode,
            mensagem: self::MENSAGEM_LIMITE_REQUISICOES,
            statusCode: Response::HTTP_TOO_MANY_REQUESTS,
        );

        return $resposta->withHeaders($cabecalhos);
    }

    private function comCabecalhosDaExcecao(JsonResponse $resposta, Throwable $e): JsonResponse
    {
        if (!($e instanceof HttpExceptionInterface)) {
            return $resposta;
        }

        return $resposta->withHeaders($e->getHeaders());
    }

    private function lidarComErrosValidacao(ValidationException $ex): JsonResponse
    {
        $internalErrorCode = method_exists($ex, 'getInternalErrorCode')
            ? $ex->getInternalErrorCode()
            : 'ERRO_VALIDACAO';

        $statusCode = method_exists($ex, 'getStatusCode')
            ? $ex->getStatusCode()
            : Response::HTTP_UNPROCESSABLE_ENTITY;

        Log::info('[ManipuladorExcecoesApi] Erro de validação', [
            'erro' => $ex->getMessage(),
            'campos' => array_keys($ex->errors()),
            'statusCode' => $statusCode,
            'internalErrorCode' => $internalErrorCode,
        ]);

        return ApiResponseFactory::error(
            code: $internalErrorCode,
            mensagem: $ex->getMessage() ?: 'Os dados fornecidos são inválidos.',
            detalhes: $ex->errors(),
            statusCode: $statusCode,
        );
    }
}
