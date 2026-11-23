<?php

declare(strict_types=1);

namespace App\Services\Conta;

use App\Data\Conta\AtualizarContaData;
use App\Enums\Conta\StatusContaEnum;
use App\Models\Conta;
use App\Repositories\Conta\Contracts\ContaRepositoryInterface;
use App\Services\Conta\Contracts\ContaServiceInterface;
use App\Services\Midia\Contracts\MidiaServiceInterface;
use Illuminate\Http\UploadedFile;

readonly class ContaService implements ContaServiceInterface
{
    private const int LADO_MAXIMO_LOGO = 600;

    public function __construct(
        private ContaRepositoryInterface $contaRepository,
        private MidiaServiceInterface $midiaService,
    ) {}

    public function criar(string $nome, ?string $cnpj, ?string $email): Conta
    {
        return $this->contaRepository->criar([
            'nome' => $nome,
            'cnpj' => $cnpj,
            'email' => $email,
            'status' => StatusContaEnum::ATIVA,
        ]);
    }

    public function atualizar(Conta $conta, AtualizarContaData $dados): Conta
    {
        return $this->contaRepository->atualizar($conta, [
            'nome' => $dados->nome,
            'cnpj' => $dados->cnpj,
            'email' => $dados->email,
            'telefone' => $dados->telefone,
        ]);
    }

    public function atualizarLogo(Conta $conta, UploadedFile $arquivo): Conta
    {
        $anterior = $conta->logo_caminho;
        $caminho = $this->midiaService->salvarImagem($arquivo, "contas/{$conta->id}/logo", self::LADO_MAXIMO_LOGO);

        $conta = $this->contaRepository->atualizar($conta, ['logo_caminho' => $caminho]);
        $this->midiaService->remover($anterior);

        return $conta;
    }

    public function removerLogo(Conta $conta): Conta
    {
        $anterior = $conta->logo_caminho;
        $conta = $this->contaRepository->atualizar($conta, ['logo_caminho' => null]);
        $this->midiaService->remover($anterior);

        return $conta;
    }
}
