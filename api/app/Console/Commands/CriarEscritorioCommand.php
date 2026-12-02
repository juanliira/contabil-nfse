<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\BusinessException;
use App\Support\Fiscal\Cnpj;
use App\UseCases\Conta\CriarEscritorioUseCase;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Cria um escritório com o Dono já ativo, sem e-mail (piloto: o contador parceiro
 * entra sem o cadastro público). A senha é digitada no terminal, escondida, por quem
 * roda o comando: nunca por opção, para não ficar no histórico do shell nem na lista
 * de processos.
 */
final class CriarEscritorioCommand extends Command
{
    protected $signature = 'escritorio:criar
        {--escritorio= : Nome do escritório}
        {--nome= : Nome do dono}
        {--email= : E-mail de login do dono (não recebe mensagem)}
        {--cnpj= : CNPJ do escritório (opcional)}
        {--telefone= : Telefone do dono (opcional)}';

    protected $description = 'Cria um escritório com o dono ativo; a senha é digitada no terminal';

    public function handle(CriarEscritorioUseCase $casoUso): int
    {
        if (!$this->input->isInteractive()) {
            $this->error('Rode em terminal interativo (docker compose exec -it): a senha é digitada, não passada por opção.');

            return self::FAILURE;
        }

        $dados = [
            'escritorio' => trim((string) $this->option('escritorio')),
            'nome' => trim((string) $this->option('nome')),
            'email' => mb_strtolower(trim((string) $this->option('email'))),
            'cnpj' => Cnpj::limpar($this->option('cnpj')),
            'telefone' => preg_replace('/\D/', '', (string) $this->option('telefone')) ?: null,
        ];
        $erros = $this->validar($dados, [
            'escritorio' => ['required', 'string', 'max:150'],
            'nome' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'cnpj' => ['nullable', 'string', 'cnpj'],
            'telefone' => ['nullable', 'string', 'max:20'],
        ]);
        if ($erros) {
            return self::FAILURE;
        }

        $senha = (string) $this->secret('Senha do dono (mínimo de 12 caracteres)');
        $confirmacao = (string) $this->secret('Repita a senha');
        if ($this->validar(['senha' => $senha, 'senha_confirmation' => $confirmacao], [
            'senha' => ['required', 'confirmed', Password::min(12)],
        ])) {
            return self::FAILURE;
        }

        try {
            $casoUso->executar($dados['escritorio'], $dados['cnpj'], $dados['nome'], $dados['email'], $dados['telefone'], $senha);
        } catch (BusinessException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Escritório criado. No primeiro acesso, o dono configura a verificação em duas etapas.');

        return self::SUCCESS;
    }

    /** @return bool true se houve erro (já impresso) */
    private function validar(array $dados, array $regras): bool
    {
        $validacao = Validator::make($dados, $regras, [], ['senha' => 'senha']);
        foreach ($validacao->errors()->all() as $erro) {
            $this->error($erro);
        }

        return $validacao->fails();
    }
}
