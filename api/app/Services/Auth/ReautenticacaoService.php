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

    public function __construct(
        private DuasEtapasServiceInterface $duasEtapasService,
        private RegistradorAcesso $registradorAcesso,
    ) {}

    public function reautenticar(User $usuario, string $senha, ?string $codigo, Session $sessao): void
    {
        $senhaCerta = $usuario->password !== null && Hash::check($senha, $usuario->password);
        // O código só é conferido com a senha certa, para não gastar passo nem código de recuperação à toa.
        $codigoCerto = !$usuario->temDuasEtapas()
            || ($senhaCerta && $codigo !== null && $this->duasEtapasService->verificarCodigo($usuario, $codigo));

        if (!$senhaCerta || !$codigoCerto) {
            $this->registradorAcesso->gravar(RegistroAcesso::REAUTENTICACAO_FALHA, $usuario);

            throw new ReautenticacaoInvalidaException;
        }

        $this->registradorAcesso->gravar(RegistroAcesso::REAUTENTICACAO, $usuario);
        $this->marcar($sessao);
    }

    public function marcar(Session $sessao): void
    {
        $sessao->put(self::CHAVE, now()->getTimestamp());
    }

    public function estaRecente(Session $sessao): bool
    {
        $em = $sessao->get(self::CHAVE);
        $validade = (int) config('seguranca.reautenticacao_minutos', 5) * 60;

        return is_int($em) && $em + $validade >= now()->getTimestamp();
    }
}
