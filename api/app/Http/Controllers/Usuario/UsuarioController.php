<?php

declare(strict_types=1);

namespace App\Http\Controllers\Usuario;

use App\Data\Usuario\AtualizarUsuarioData;
use App\Data\Usuario\ConvidarUsuarioData;
use App\Enums\Permissao\PermissoesEnum;
use App\Enums\Usuario\TipoUsuarioEnum;
use App\Exceptions\Usuario\UsuarioNaoEncontradoException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Usuario\AtualizarUsuarioRequest;
use App\Http\Requests\Usuario\ConvidarUsuarioRequest;
use App\Http\Requests\Usuario\ListarUsuariosRequest;
use App\Http\Resources\UsuarioResource;
use App\Http\Responses\ApiResponseFactory;
use App\Services\Usuario\Contracts\UsuarioServiceInterface;
use App\UseCases\Usuario\ConvidarUsuarioUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UsuarioController extends Controller
{
    public function __construct(
        private readonly UsuarioServiceInterface $usuarioService,
    ) {}

    public function index(ListarUsuariosRequest $request): JsonResponse
    {
        $porPagina = (int) $request->input('perPage', 25);
        $pagina = (int) $request->input('page', 1);

        $resultado = $this->usuarioService->listar(
            conta: $request->conta(),
            filtros: [
                'busca' => $request->input('busca'),
                'status' => $request->input('status'),
                'tipo' => $request->user()->hasPermissionTo(PermissoesEnum::EQUIPE_GERENCIAR->value)
                    ? $request->input('tipo') : TipoUsuarioEnum::CLIENTE->value,
            ],
            pagina: $pagina,
            porPagina: $porPagina,
        );

        return ApiResponseFactory::successList(
            itens: UsuarioResource::collection($resultado->items()),
            mensagem: 'Usuários listados com sucesso.',
            totalItens: $resultado->total(),
            paginaAtual: $resultado->currentPage(),
            itensNaPagina: $porPagina,
        );
    }

    public function show(Request $request, string $contaExternalId, int $usuarioId): JsonResponse
    {
        $usuario = $this->usuarioService->buscar($usuarioId);
        if ($usuario->ehDoEscritorio() && !$request->user()->hasPermissionTo(PermissoesEnum::EQUIPE_GERENCIAR->value)) {
            throw new UsuarioNaoEncontradoException;
        }
        $usuario->load('roles');

        return ApiResponseFactory::success(
            dados: UsuarioResource::make($usuario),
            mensagem: 'Usuário encontrado.',
        );
    }

    public function store(ConvidarUsuarioRequest $request, ConvidarUsuarioUseCase $casoUso): JsonResponse
    {
        $convidado = $casoUso->executar(
            conta: $request->conta(),
            autor: $request->user(),
            dados: ConvidarUsuarioData::fromRequest($request),
        );

        return ApiResponseFactory::success(
            dados: UsuarioResource::make($convidado->load('roles')),
            mensagem: 'Convite enviado com sucesso.',
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function reenviarConvite(Request $request, ConvidarUsuarioUseCase $casoUso, string $contaExternalId, int $usuarioId): JsonResponse
    {
        $convidado = $this->usuarioService->buscar($usuarioId);
        $casoUso->reenviar($request->conta(), $request->user(), $convidado);

        return ApiResponseFactory::success(dados: [], mensagem: 'Convite reenviado com sucesso.');
    }

    public function update(AtualizarUsuarioRequest $request, string $contaExternalId, int $usuarioId): JsonResponse
    {
        $alvo = $this->usuarioService->buscar($usuarioId);

        $usuario = $this->usuarioService->atualizar(
            autor: $request->user(),
            alvo: $alvo,
            dados: AtualizarUsuarioData::fromRequest($request),
        );

        return ApiResponseFactory::success(
            dados: UsuarioResource::make($usuario->load('roles')),
            mensagem: 'Usuário atualizado com sucesso.',
        );
    }
}
