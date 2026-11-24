<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Exceptions\Auth\ReautenticacaoInvalidaException;
use App\Models\RegistroAcesso;
use App\Models\User;
use App\Services\Auth\Contracts\DuasEtapasServiceInterface;
use App\Services\Auth\Contracts\ReautenticacaoServiceInterface;
use App\Support\Acesso\RegistradorAcesso;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Hash;

readonly class ReautenticacaoService implements ReautenticacaoServiceInterface
{
    private const string CHAVE = 'reautenticado_em';

    private const string CHAVE_EXPLICITA = 'reautenticado_explicito_em';

    public function __construct(
        private DuasEtapasServiceInterface $duasEtapasService,
        private RegistradorAcesso $registradorAcesso,
    ) {}

    public function reautenticar(User $usuario, #[\SensitiveParameter] string $senha, #[\SensitiveParameter] ?string $codigo, Session $sessao): void
    {
        $senhaCerta = $usuario->password !== null && Hash::check($senha, $usuario->password);
        // O código só é conferido com a senha certa, para não gastar passo nem código de recuperação à toa.
        $codigoCerto = !$usuario->pedeCodigoDuasEtapas()
            || ($senhaCerta && $codigo !== null && $this->duasEtapasService->verificarCodigo($usuario, $codigo));

        if (!$senhaCerta || !$codigoCerto) {
            $this->registradorAcesso->gravar(RegistroAcesso::REAUTENTICACAO_FALHA, $usuario);

            throw new ReautenticacaoInvalidaException;
        }

        $this->registradorAcesso->gravar(RegistroAcesso::REAUTENTICACAO, $usuario);
        $this->marcar($sessao, explicita: true);
    }

    public function marcar(Session $sessao, bool $explicita = false): void
    {
        $agora = now()->getTimestamp();
        $sessao->put(self::CHAVE, $agora);

        if ($explicita) {
            $sessao->put(self::CHAVE_EXPLICITA, $agora);
        }
    }

    public function estaRecente(Session $sessao, bool $exigirExplicita = false): bool
    {
        $em = $sessao->get($exigirExplicita ? self::CHAVE_EXPLICITA : self::CHAVE);
        $validade = (int) config('seguranca.reautenticacao_minutos', 5) * 60;

        return is_int($em) && $em + $validade >= now()->getTimestamp();
    }
}
