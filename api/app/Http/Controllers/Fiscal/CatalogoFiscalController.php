<?php

declare(strict_types=1);

namespace App\Http\Controllers\Fiscal;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Fiscal\CatalogoFiscal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Busca no catálogo fiscal oficial (Etapa 4B), para cadastrar atividades sem digitar código. */
class CatalogoFiscalController extends Controller
{
    public function __construct(private readonly CatalogoFiscal $catalogo) {}

    public function servicos(Request $request): JsonResponse
    {
        $busca = $request->string('busca')->limit(100, '')->toString();

        return ApiResponseFactory::success(
            dados: array_map(fn (array $s) => $this->servico($s), $this->catalogo->buscarServicos($busca, 20)),
            mensagem: 'Serviços da lista nacional.',
        );
    }

    public function servicoComNbs(string $contaExternalId, string $codigo): JsonResponse
    {
        $servico = $this->catalogo->servico($codigo);
        if ($servico === null) {
            return ApiResponseFactory::notFound('Código fora da lista nacional de serviços.', 'SERVICO_NAO_ENCONTRADO');
        }

        return ApiResponseFactory::success(dados: [
            ...$this->servico($servico),
            'nbs' => $this->catalogo->nbsDoItem($servico['item']),
        ], mensagem: 'Serviço da lista nacional.');
    }

    /** @param  array{codigo: string, item: string, descricao: string}  $s @return array<string, mixed> */
    private function servico(array $s): array
    {
        return [
            'codigo' => $s['codigo'],
            'item' => $s['item'],
            'descricao' => $s['descricao'],
            'exigeObra' => in_array($s['codigo'], (array) config('nfse.servicos_com_obra'), true),
        ];
    }
}
