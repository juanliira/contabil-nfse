<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CodigoDuasEtapasRequest;
use App\Http\Requests\Auth\ReautenticarRequest;
use App\Http\Resources\UsuarioAutenticadoResource;
use App\Http\Responses\ApiResponseFactory;
use App\Models\User;
use App\Services\Auth\Contracts\DuasEtapasServiceInterface;
use App\Services\Auth\Contracts\ReautenticacaoServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Configuração da verificação em duas etapas da própria pessoa e a
 * reautenticação para ações sensíveis (ESPECIFICACAO §4.1).
 */
class DuasEtapasController extends Controller
{
    public function __construct(
        private readonly DuasEtapasServiceInterface $duasEtapasService,
        private readonly ReautenticacaoServiceInterface $reautenticacaoService,
    ) {}

    public function iniciar(Request $request): JsonResponse
    {
        $dados = $this->duasEtapasService->iniciarConfiguracao($this->usuario($request));

        return ApiResponseFactory::success(
            dados: $dados,
            mensagem: 'Leia o QR code no aplicativo autenticador e digite o código gerado.',
        );
    }

    public function confirmar(CodigoDuasEtapasRequest $request): JsonResponse
    {
        $usuario = $this->usuario($request);
        $codigos = $this->duasEtapasService->confirmarConfiguracao($usuario, (string) $request->input('codigo'));

        return ApiResponseFactory::success(
            dados: [
                'codigosRecuperacao' => $codigos,
                'usuario' => UsuarioAutenticadoResource::make($usuario->refresh()),
            ],
            mensagem: 'Verificação em duas etapas ativada. Guarde os códigos de recuperação.',
        );
    }

    public function novosCodigos(Request $request): JsonResponse
    {
        $codigos = $this->duasEtapasService->gerarNovosCodigosRecuperacao($this->usuario($request));

        return ApiResponseFactory::success(
            dados: ['codigosRecuperacao' => $codigos],
            mensagem: 'Novos códigos gerados. Os anteriores deixaram de valer.',
        );
    }

    public function desativar(Request $request): JsonResponse
    {
        $usuario = $this->usuario($request);
        $this->duasEtapasService->desativar($usuario);

        return ApiResponseFactory::success(
            dados: UsuarioAutenticadoResource::make($usuario->refresh()),
            mensagem: 'Verificação em duas etapas desativada.',
        );
    }

    public function reautenticar(ReautenticarRequest $request): JsonResponse
    {
        $this->reautenticacaoService->reautenticar(
            usuario: $this->usuario($request),
            senha: (string) $request->input('senha'),
            codigo: $request->filled('codigo') ? (string) $request->input('codigo') : null,
            sessao: $request->session(),
        );

        return ApiResponseFactory::success(
            dados: ['validoPorMinutos' => (int) config('seguranca.reautenticacao_minutos', 5)],
            mensagem: 'Identidade confirmada.',
        );
    }

    private function usuario(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
