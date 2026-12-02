<?php

declare(strict_types=1);

namespace App\Services\Usuario;

use App\Data\Usuario\AtualizarUsuarioData;
use App\Enums\Auth\TipoTokenJwtEnum;
use App\Enums\Permissao\PapelEnum;
use App\Enums\Permissao\PermissoesEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use App\Enums\Usuario\TipoUsuarioEnum;
use App\Exceptions\Usuario\ConviteInvalidoException;
use App\Exceptions\Usuario\EmailEmUsoException;
use App\Exceptions\Usuario\OperacaoUsuarioNaoPermitidaException;
use App\Models\Conta;
use App\Models\User;
use App\Repositories\User\Contracts\UserRepositoryInterface;
use App\Services\Auth\Contracts\JwtServiceInterface;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use App\Services\Usuario\Contracts\UsuarioServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

readonly class UsuarioService implements UsuarioServiceInterface
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private PapelServiceInterface $papelService,
        private JwtServiceInterface $jwtService,
    ) {}

    public function criarDono(Conta $conta, string $nome, string $email, ?string $telefone, #[\SensitiveParameter] string $senha): User
    {
        $this->garantirEmailLivre($email);

        $usuario = $this->userRepository->criar([
            'conta_id' => $conta->id,
            'tipo' => TipoUsuarioEnum::ESCRITORIO,
            'name' => $nome,
            'email' => $email,
            'telefone' => $telefone,
            'password' => $senha,
            'status' => StatusUsuarioEnum::ATIVO,
        ]);

        $this->papelService->atribuir($usuario, PapelEnum::DONO);

        return $usuario;
    }

    public function criarDonoPeloOperador(Conta $conta, string $nome, string $email, ?string $telefone, #[\SensitiveParameter] string $senha): User
    {
        $dono = $this->criarDono($conta, $nome, $email, $telefone, $senha);
        $this->userRepository->confirmarVerificacaoEmail($dono);

        return $dono->refresh();
    }

    public function criarConvidado(User $autor, Conta $conta, string $nome, string $email, ?string $telefone, PapelEnum $papel): User
    {
        if ($papel === PapelEnum::DONO) {
            throw new OperacaoUsuarioNaoPermitidaException('Não é possível convidar outro dono.');
        }

        $this->garantirPodeGerenciar($autor, $papel->tipoUsuario());
        $this->garantirEmailLivre($email);

        $usuario = $this->userRepository->criar([
            'conta_id' => $conta->id,
            'tipo' => $papel->tipoUsuario(),
            'name' => $nome,
            'email' => $email,
            'telefone' => $telefone,
            'status' => StatusUsuarioEnum::CONVIDADO,
        ]);

        $this->papelService->atribuir($usuario, $papel);

        return $usuario;
    }

    public function emitirTokenConvite(User $usuario): string
    {
        return $this->jwtService->emitir(
            claims: [
                'sub' => $usuario->id,
                'conta_id' => $usuario->conta_id,
                'tipo' => TipoTokenJwtEnum::CONVITE->value,
            ],
            expiracaoHoras: (int) config('auth.convite_expiracao_horas', 72),
        );
    }

    public function aceitarConvite(int $usuarioId, int $contaId, #[\SensitiveParameter] string $senha, ?string $nome): User
    {
        // Transição convidado → ativo com a linha travada: com dois links válidos ao mesmo tempo,
        // o segundo pedido espera o primeiro e encontra o usuário já ativo. Fica na transação de
        // quem chama (AceitarConviteUseCase), junto com a senha e o aceite legal.
        return DB::transaction(function () use ($usuarioId, $contaId, $senha, $nome): User {
            $usuario = $this->userRepository->travarParaAtualizar($usuarioId);

            if ($usuario === null || $usuario->conta_id !== $contaId || $usuario->status !== StatusUsuarioEnum::CONVIDADO) {
                throw new ConviteInvalidoException;
            }

            $dados = ['status' => StatusUsuarioEnum::ATIVO];

            if ($nome !== null && $nome !== '') {
                $dados['name'] = $nome;
            }

            $usuario = $this->userRepository->atualizar($usuario, $dados);
            $this->userRepository->atualizarSenha($usuario, $senha);
            // O link chegou no e-mail dele: aceitar o convite comprova o e-mail.
            $this->userRepository->confirmarVerificacaoEmail($usuario);

            return $usuario->refresh();
        });
    }

    public function listar(Conta $conta, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator
    {
        return $this->userRepository->listarDaConta($conta->id, $filtros, $pagina, $porPagina);
    }

    public function buscar(int $usuarioId): User
    {
        return $this->userRepository->buscarPorId($usuarioId);
    }

    public function atualizar(User $autor, User $alvo, AtualizarUsuarioData $dados): User
    {
        $alteraPapelOuStatus = $dados->papel !== null || $dados->status !== null;

        if ($alteraPapelOuStatus) {
            $this->validarAlteracaoDePapelOuStatus($autor, $alvo, $dados);
        }

        if ($dados->papel !== null) {
            $this->papelService->atribuir($alvo, $dados->papel);
        }

        $campos = [];

        if ($dados->status !== null) {
            $campos['status'] = $dados->status;
        }

        if ($campos !== []) {
            $alvo = $this->userRepository->atualizar($alvo, $campos);
        }

        // Desativado perde o acesso na hora: tokens e sessões abertas.
        if ($dados->status === StatusUsuarioEnum::INATIVO) {
            $alvo->tokens()->delete();
            $this->userRepository->encerrarSessoes($alvo);
        }

        return $alvo;
    }

    public function garantirConvitePendente(User $usuario): void
    {
        if ($usuario->status !== StatusUsuarioEnum::CONVIDADO) {
            throw new OperacaoUsuarioNaoPermitidaException('Este usuário já aceitou o convite.');
        }
    }

    public function garantirPodeGerenciar(User $autor, TipoUsuarioEnum $tipoDoAlvo): void
    {
        $permissao = $tipoDoAlvo === TipoUsuarioEnum::ESCRITORIO
            ? PermissoesEnum::EQUIPE_GERENCIAR
            : PermissoesEnum::CLIENTES_GERENCIAR;

        if (!$autor->hasPermissionTo($permissao->value)) {
            throw new OperacaoUsuarioNaoPermitidaException(
                $tipoDoAlvo === TipoUsuarioEnum::ESCRITORIO
                    ? 'Só o dono do escritório gerencia a equipe.'
                    : 'Você não pode gerenciar usuários de clientes.'
            );
        }
    }

    private function validarAlteracaoDePapelOuStatus(User $autor, User $alvo, AtualizarUsuarioData $dados): void
    {
        if ($autor->id === $alvo->id) {
            throw new OperacaoUsuarioNaoPermitidaException('Você não pode alterar o próprio papel ou status.');
        }

        if ($this->papelService->papelDe($alvo) === PapelEnum::DONO) {
            throw new OperacaoUsuarioNaoPermitidaException('O papel e o status do dono não podem ser alterados.');
        }

        $this->garantirPodeGerenciar($autor, $alvo->tipo);

        if ($dados->papel === PapelEnum::DONO) {
            throw new OperacaoUsuarioNaoPermitidaException('Não é possível promover um usuário a dono.');
        }

        // O lado (escritório ou cliente) é fixo: cliente não vira equipe e vice-versa.
        if ($dados->papel !== null && $dados->papel->tipoUsuario() !== $alvo->tipo) {
            throw new OperacaoUsuarioNaoPermitidaException('Não é possível mover um usuário entre escritório e cliente.');
        }

        if ($dados->status === StatusUsuarioEnum::CONVIDADO) {
            throw new OperacaoUsuarioNaoPermitidaException('Status inválido para alteração.');
        }

        if ($dados->status !== null && $alvo->status === StatusUsuarioEnum::CONVIDADO) {
            throw new OperacaoUsuarioNaoPermitidaException('O usuário ainda não aceitou o convite.');
        }
    }

    private function garantirEmailLivre(string $email): void
    {
        if ($this->userRepository->emailEmUso($email)) {
            throw new EmailEmUsoException;
        }
    }
}
