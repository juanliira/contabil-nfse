<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Data\Conta\CadastrarContaData;
use App\Enums\Auth\TipoEmailVerificacaoEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AceitarConviteRequest;
use App\Http\Requests\Auth\CodigoDuasEtapasRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RedefinirSenhaRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\SolicitarRedefinicaoSenhaRequest;
use App\Http\Requests\Auth\ValidarConviteRequest;
use App\Http\Requests\Auth\VerificarEmailRequest;
use App\Http\Resources\UsuarioAutenticadoResource;
use App\Http\Responses\ApiResponseFactory;
use App\Models\User;
use App\Repositories\Conta\Contracts\ContaRepositoryInterface;
use App\Repositories\User\Contracts\UserRepositoryInterface;
use App\Services\Auth\Contracts\LoginServiceInterface;
use App\Services\Auth\Contracts\RedefinicaoSenhaServiceInterface;
use App\Services\Auth\Contracts\VerificacaoEmailServiceInterface;
use App\UseCases\Conta\CadastrarContaUseCase;
use App\UseCases\Usuario\AceitarConviteUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Erros de domínio (credenciais, código, token, e-mail em uso, convite) sobem
 * como exceções tipadas e viram envelope no `ManipuladorExcecoesApi`.
 */
class AuthController extends Controller
{
    public function __construct(
        private readonly LoginServiceInterface $loginService,
        private readonly VerificacaoEmailServiceInterface $verificacaoEmailService,
        private readonly RedefinicaoSenhaServiceInterface $redefinicaoSenhaService,
    ) {}

    /**
     * Primeiro passo. Sem duas etapas, já entra; com duas etapas, responde
     * `duasEtapasPendente` e espera o código em `/login/duas-etapas`.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $usuario = $this->loginService->entrarComSenha(
            email: (string) $request->input('email'),
            senha: (string) $request->input('senha'),
            sessao: $request->session(),
        );

        if ($usuario === null) {
            return ApiResponseFactory::success(
                dados: ['duasEtapasPendente' => true],
                mensagem: 'Digite o código do aplicativo autenticador.',
            );
        }

        return ApiResponseFactory::success(
            dados: UsuarioAutenticadoResource::make($usuario),
            mensagem: 'Login realizado com sucesso.',
        );
    }

    public function loginDuasEtapas(CodigoDuasEtapasRequest $request): JsonResponse
    {
        $usuario = $this->loginService->concluirComCodigo((string) $request->input('codigo'), $request->session());

        return ApiResponseFactory::success(
            dados: UsuarioAutenticadoResource::make($usuario),
            mensagem: 'Login realizado com sucesso.',
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        // Bearer: apaga o token. Sessão (SPA): o Sanctum injeta TransientToken, sem delete().
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } else {
            $this->encerrarSessao($request);
        }

        return ApiResponseFactory::success(dados: [], mensagem: 'Logout realizado com sucesso.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponseFactory::success(
            dados: UsuarioAutenticadoResource::make($request->user()),
            mensagem: 'Usuário autenticado.',
        );
    }

    public function register(RegisterRequest $request, CadastrarContaUseCase $casoUso): JsonResponse
    {
        $dono = $casoUso->executar(CadastrarContaData::fromRequest($request));

        $this->loginService->autenticar($dono, $request->session());

        return ApiResponseFactory::success(
            dados: UsuarioAutenticadoResource::make($dono),
            mensagem: 'Conta criada com sucesso. Verifique seu e-mail.',
            statusCode: Response::HTTP_CREATED,
        );
    }

    public function reenviarVerificacaoEmail(Request $request): JsonResponse
    {
        /** @var User $usuario */
        $usuario = $request->user();

        if ($usuario->email_verified_at === null) {
            $this->verificacaoEmailService->enviarToken($usuario, TipoEmailVerificacaoEnum::REENVIO);
        }

        return ApiResponseFactory::success(dados: [], mensagem: 'Se o e-mail ainda não foi verificado, enviamos um novo link.');
    }

    public function verificarEmail(VerificarEmailRequest $request): JsonResponse
    {
        $this->verificacaoEmailService->verificar((string) $request->input('token'));

        return ApiResponseFactory::success(dados: [], mensagem: 'E-mail verificado com sucesso.');
    }

    public function solicitarRedefinicaoSenha(SolicitarRedefinicaoSenhaRequest $request): JsonResponse
    {
        $this->redefinicaoSenhaService->enviarLink((string) $request->input('email'));

        // Resposta igual exista ou não o e-mail (não revela contas cadastradas).
        return ApiResponseFactory::success(
            dados: [],
            mensagem: 'Se o e-mail estiver cadastrado, você receberá um link para redefinir a senha.',
        );
    }

    public function redefinirSenha(RedefinirSenhaRequest $request): JsonResponse
    {
        $this->redefinicaoSenhaService->redefinir(
            token: (string) $request->input('token'),
            novaSenha: (string) $request->input('novaSenha'),
        );

        return ApiResponseFactory::success(dados: [], mensagem: 'Senha redefinida com sucesso.');
    }

    public function validarConvite(
        ValidarConviteRequest $request,
        AceitarConviteUseCase $casoUso,
        UserRepositoryInterface $userRepository,
        ContaRepositoryInterface $contaRepository,
    ): JsonResponse {
        $claims = $casoUso->claimsDoConvite((string) $request->input('token'));
        $usuario = $userRepository->buscarPorIdGlobal((int) $claims['sub']);
        $conta = $contaRepository->buscarPorId((int) $claims['conta_id']);

        return ApiResponseFactory::success(
            dados: [
                'nome' => $usuario->name,
                'email' => $usuario->email,
                'tipo' => $usuario->tipo->value,
                'conta' => ['nome' => $conta->nome],
                'pendente' => !$usuario->estaAtivo(),
            ],
            mensagem: 'Convite válido.',
        );
    }

    public function aceitarConvite(AceitarConviteRequest $request, AceitarConviteUseCase $casoUso): JsonResponse
    {
        $usuario = $casoUso->executar(
            token: (string) $request->input('token'),
            senha: (string) $request->input('senha'),
            nome: $request->filled('nome') ? trim((string) $request->input('nome')) : null,
        );

        $this->loginService->autenticar($usuario, $request->session());

        return ApiResponseFactory::success(
            dados: UsuarioAutenticadoResource::make($usuario),
            mensagem: 'Convite aceito com sucesso.',
        );
    }

    private function encerrarSessao(Request $request): void
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }
}
