<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\Auth\CodigoDuasEtapasInvalidoException;
use App\Exceptions\Auth\CredenciaisInvalidasException;
use App\Exceptions\Auth\DesafioLoginExpiradoException;
use App\Exceptions\Auth\MuitasTentativasDuasEtapasException;
use App\Exceptions\Usuario\UsuarioInativoException;
use App\Models\RegistroAcesso;
use App\Models\User;
use App\Services\Auth\Contracts\DuasEtapasServiceInterface;
use App\Services\Auth\Contracts\LoginServiceInterface;
use App\Services\Auth\Contracts\ReautenticacaoServiceInterface;
use App\Support\Acesso\RegistradorAcesso;
use Illuminate\Auth\Events\Failed;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;

readonly class LoginService implements LoginServiceInterface
{
    private const string CHAVE_DESAFIO = 'login.desafio';

    // Limite por pessoa, além do limite por IP da rota: quem tem a senha não testa
    // códigos à vontade trocando de IP ou recomeçando o desafio.
    private const int ERROS_POR_USUARIO = 10;

    private const int JANELA_ERROS_SEGUNDOS = 15 * 60;

    public function __construct(
        private DuasEtapasServiceInterface $duasEtapasService,
        private ReautenticacaoServiceInterface $reautenticacaoService,
        private RegistradorAcesso $registradorAcesso,
    ) {}

    public function entrarComSenha(string $email, #[\SensitiveParameter] string $senha, Session $sessao): ?User
    {
        $credenciais = ['email' => mb_strtolower(trim($email)), 'password' => $senha];
        $guarda = Auth::guard('web');

        // `validate` confere sem autenticar: quem tem duas etapas ainda não pode entrar aqui.
        if (!$guarda->validate($credenciais)) {
            $tentado = $guarda->getLastAttempted();
            Event::dispatch(new Failed('web', $tentado instanceof User ? $tentado : null, ['email' => $credenciais['email']]));

            throw new CredenciaisInvalidasException;
        }

        /** @var User $usuario */
        $usuario = $guarda->getLastAttempted();

        if (!$usuario->estaAtivo()) {
            throw new UsuarioInativoException;
        }

        if ($usuario->pedeCodigoDuasEtapas()) {
            $sessao->put(self::CHAVE_DESAFIO, [
                'usuario_id' => $usuario->id,
                'expira_em' => now()->addMinutes((int) config('seguranca.desafio_login_minutos', 5))->getTimestamp(),
                'tentativas' => 0,
            ]);

            return null;
        }

        $this->autenticar($usuario, $sessao);

        return $usuario;
    }

    public function concluirComCodigo(#[\SensitiveParameter] string $codigo, Session $sessao): User
    {
        $desafio = $sessao->get(self::CHAVE_DESAFIO);

        if (!is_array($desafio) || ($desafio['expira_em'] ?? 0) < now()->getTimestamp()) {
            $sessao->forget(self::CHAVE_DESAFIO);

            throw new DesafioLoginExpiradoException;
        }

        $usuario = User::query()->withoutGlobalScopes()->find($desafio['usuario_id']);

        if ($usuario === null || !$usuario->estaAtivo()) {
            $sessao->forget(self::CHAVE_DESAFIO);

            throw new DesafioLoginExpiradoException;
        }

        $chaveLimite = "duas-etapas:{$usuario->id}";

        if (RateLimiter::tooManyAttempts($chaveLimite, self::ERROS_POR_USUARIO)) {
            throw new MuitasTentativasDuasEtapasException((int) ceil(RateLimiter::availableIn($chaveLimite) / 60));
        }

        if (!$this->duasEtapasService->verificarCodigo($usuario, $codigo)) {
            RateLimiter::hit($chaveLimite, self::JANELA_ERROS_SEGUNDOS);
            $this->registradorAcesso->gravar(RegistroAcesso::DUAS_ETAPAS_FALHA, $usuario);
            $this->contarTentativa($sessao, $desafio);

            throw new CodigoDuasEtapasInvalidoException;
        }

        RateLimiter::clear($chaveLimite);
        $sessao->forget(self::CHAVE_DESAFIO);
        $this->autenticar($usuario, $sessao);

        return $usuario;
    }

    public function autenticar(User $usuario, Session $sessao): void
    {
        Auth::guard('web')->login($usuario);
        $sessao->regenerate();
        $this->reautenticacaoService->marcar($sessao);
    }

    /** @param  array{usuario_id: int, expira_em: int, tentativas: int}  $desafio */
    private function contarTentativa(Session $sessao, array $desafio): void
    {
        $desafio['tentativas']++;

        // Esgotou as tentativas: volta para a senha (e o limite por IP da rota segura o resto).
        if ($desafio['tentativas'] >= (int) config('seguranca.desafio_login_tentativas', 5)) {
            $sessao->forget(self::CHAVE_DESAFIO);

            return;
        }

        $sessao->put(self::CHAVE_DESAFIO, $desafio);
    }
}
