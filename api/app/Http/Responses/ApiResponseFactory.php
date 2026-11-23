<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class ApiResponseFactory
{
    /**
     * @param  array<string, mixed>|null  $extras  chaves adicionais no topo do envelope,
     *                                             ao lado de `payload` (mesmo lugar do
     *                                             `metadata` de `successList`)
     */
    public static function success(
        mixed $dados,
        string $mensagem,
        int $statusCode = Response::HTTP_OK,
        ?array $extras = null,
    ): JsonResponse {
        return new JsonResponse([
            'sucesso' => true,
            'mensagem' => $mensagem,
            'payload' => $dados,
            ...($extras ?? []),
        ], $statusCode);
    }

    public static function successList(
        Collection|ResourceCollection|array $itens,
        string $mensagem,
        ?int $totalItens = null,
        ?int $paginaAtual = null,
        ?int $itensNaPagina = null,
        int $statusCode = Response::HTTP_OK,
    ): JsonResponse {
        $response = [
            'sucesso' => true,
            'mensagem' => $mensagem,
            'payload' => $itens,
        ];

        if ($totalItens !== null && $itensNaPagina !== null) {
            $totalPaginas = ceil($totalItens / $itensNaPagina) ?: 1;

            $response['metadata'] = [
                'totalItens' => $totalItens,
                'totalPaginas' => $totalPaginas,
                'paginaAtual' => $paginaAtual,
                'itensNaPagina' => $itensNaPagina,
                'temProximaPagina' => $paginaAtual < $totalPaginas,
                'temPaginaAnterior' => $paginaAtual > 1,
                'proximaPagina' => $paginaAtual < $totalPaginas ? $paginaAtual + 1 : null,
                'paginaAnterior' => $paginaAtual > 1 ? $paginaAtual - 1 : null,
                'primeiraPagina' => 1,
                'ultimaPagina' => $totalPaginas,
            ];
        }

        return new JsonResponse($response, $statusCode);
    }

    public static function noContent(): JsonResponse
    {
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    public static function error(
        string $code,
        string $mensagem,
        ?array $detalhes = null,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return new JsonResponse([
            'erro' => [
                'codigo' => $code,
                'mensagem' => $mensagem,
                'detalhes' => $detalhes,
            ],
        ], $statusCode);
    }

    public static function unauthorized(string $message = 'Não autorizado'): JsonResponse
    {
        return self::error('NAO_AUTORIZADO', $message, null, Response::HTTP_UNAUTHORIZED);
    }

    public static function forbidden(string $mensagem = 'Proibido'): JsonResponse
    {
        return self::error('PROIBIDO', $mensagem, null, Response::HTTP_FORBIDDEN);
    }

    public static function internalServerError(
        string $mensagem = 'Erro interno do servidor',
        ?array $detalhes = null,
    ): JsonResponse {
        return self::error('ERRO_INTERNO', $mensagem, $detalhes, Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    public static function notFound(string $mensagem = 'Recurso não encontrado', ?string $codigo = null): JsonResponse
    {
        return self::error($codigo ?? 'NAO_ENCONTRADO', $mensagem, null, Response::HTTP_NOT_FOUND);
    }
}
