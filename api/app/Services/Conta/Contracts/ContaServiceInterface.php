<?php

declare(strict_types=1);

namespace App\Services\Conta\Contracts;

use App\Data\Conta\AtualizarContaData;
use App\Models\Conta;
use Illuminate\Http\UploadedFile;

interface ContaServiceInterface
{
    public function criar(string $nome, ?string $cnpj, ?string $email): Conta;

    public function atualizar(Conta $conta, AtualizarContaData $dados): Conta;

    /** Troca o logo (o anterior é apagado do armazenamento). */
    public function atualizarLogo(Conta $conta, UploadedFile $arquivo): Conta;

    public function removerLogo(Conta $conta): Conta;
}
