<?php

declare(strict_types=1);

namespace App\Repositories\Nota\Contracts;

use App\Models\Empresa;
use App\Models\Tomador;
use Illuminate\Support\Collection;

interface TomadorRepositoryInterface
{
    /**
     * Cria ou atualiza pelo documento e marca o uso agora.
     *
     * @param  array{tipo: string, documento: string, nome: string, email: ?string, endereco: ?array<string, string|null>}  $dados
     */
    public function salvarUso(Empresa $empresa, array $dados): Tomador;

    /** @return Collection<int, Tomador> */
    public function recentes(Empresa $empresa, ?string $busca, int $limite): Collection;
}
