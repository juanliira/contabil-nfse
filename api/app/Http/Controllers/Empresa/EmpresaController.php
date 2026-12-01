<?php

declare(strict_types=1);

namespace App\Http\Controllers\Empresa;

use App\Data\Empresa\SalvarEmpresaData;
use App\Enums\Permissao\PermissoesEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Empresa\DefinirAtivaRequest;
use App\Http\Requests\Empresa\DefinirClientesRequest;
use App\Http\Requests\Empresa\ListarEmpresasRequest;
use App\Http\Requests\Empresa\SalvarEmpresaRequest;
use App\Http\Resources\Empresa\EmpresaListaResource;
use App\Http\Resources\Empresa\EmpresaResource;
use App\Http\Responses\ApiResponseFactory;
use App\Models\Empresa;
use App\Services\Empresa\Contracts\EmpresaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmpresaController extends Controller
{
    public function __construct(private readonly EmpresaServiceInterface $empresaService) {}

    public function index(ListarEmpresasRequest $request): JsonResponse
    {
        $porPagina = (int) $request->input('perPage', 50);
        $resultado = $this->empresaService->listar(
            usuario: $request->user(),
            filtros: [
                'busca' => $request->input('busca'),
                'ativa' => $request->has('ativa') ? $request->boolean('ativa') : null,
            ],
            pagina: (int) $request->input('page', 1),
            porPagina: $porPagina,
        );

        return ApiResponseFactory::successList(
            itens: EmpresaListaResource::collection($resultado->items()),
            mensagem: 'Empresas listadas.',
            totalItens: $resultado->total(),
            paginaAtual: $resultado->currentPage(),
            itensNaPagina: $porPagina,
        );
    }

    public function show(Request $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);

        return $this->resposta($request, $empresa, 'Empresa encontrada.');
    }

    public function consultarCnpj(Request $request, string $contaExternalId, string $cnpj): JsonResponse
    {
        $dados = $this->empresaService->consultarCnpj(strtoupper($cnpj));

        if ($dados === null) {
            return ApiResponseFactory::notFound('CNPJ não encontrado na Receita Federal.', 'CNPJ_NAO_ENCONTRADO');
        }

        return ApiResponseFactory::success(dados: $dados->paraArray(), mensagem: 'Dados do CNPJ.');
    }

    public function store(SalvarEmpresaRequest $request): JsonResponse
    {
        $empresa = $this->empresaService->criar($request->conta(), SalvarEmpresaData::fromRequest($request));

        return $this->resposta($request, $empresa, 'Empresa cadastrada.', Response::HTTP_CREATED);
    }

    public function update(SalvarEmpresaRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $empresa = $this->empresaService->atualizar($empresa, SalvarEmpresaData::fromRequest($request));

        return $this->resposta($request, $empresa, 'Empresa atualizada.');
    }

    public function ativa(DefinirAtivaRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $empresa = $this->empresaService->definirAtiva($empresa, $request->boolean('ativa'));

        return $this->resposta($request, $empresa, $empresa->ativa ? 'Empresa reativada.' : 'Empresa desativada.');
    }

    public function clientes(DefinirClientesRequest $request, string $contaExternalId, int $empresaId): JsonResponse
    {
        $empresa = $this->empresaService->buscar($request->user(), $empresaId);
        $empresa = $this->empresaService->definirClientes($empresa, (array) $request->input('usuarioIds'));

        return $this->resposta($request, $empresa, 'Clientes da empresa atualizados.');
    }

    /** Quem gerencia vê os clientes vinculados; o cliente não vê os outros sócios (minimização). */
    private function resposta(Request $request, Empresa $empresa, string $mensagem, int $status = Response::HTTP_OK): JsonResponse
    {
        $empresa->load('certificadoAtivo');

        if ($request->user()->hasPermissionTo(PermissoesEnum::EMPRESAS_GERENCIAR->value)) {
            $empresa->load(['usuarios' => fn ($q) => $q->orderBy('name')]);
        }

        return ApiResponseFactory::success(dados: EmpresaResource::make($empresa), mensagem: $mensagem, statusCode: $status);
    }
}
