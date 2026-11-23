<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Models\Conta;

/**
 * Conta (tenant) da requisição atual. Preenchida pelo middleware
 * `verificar.conta` e lida pelo global scope de `PertenceAConta`.
 */
final class ContextoConta
{
    private ?Conta $conta = null;

    public function definir(Conta $conta): void
    {
        $this->conta = $conta;
        setPermissionsTeamId($conta->id);
    }

    public function limpar(): void
    {
        $this->conta = null;
    }

    public function conta(): ?Conta
    {
        return $this->conta;
    }

    public function contaId(): ?int
    {
        return $this->conta?->id;
    }

    public function temConta(): bool
    {
        return $this->conta !== null;
    }
}
