<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\Empresa;
use App\Models\User;

trait CriaEmpresas
{
    /** Empresa da conta do usuário; se ele for cliente, já vinculada a ele. */
    protected function criarEmpresa(User $dono, array $atributos = [], ?User $cliente = null): Empresa
    {
        $empresa = Empresa::factory()->create(['conta_id' => $dono->conta_id, ...$atributos]);

        if ($cliente !== null) {
            $empresa->usuarios()->attach($cliente->id, ['conta_id' => $empresa->conta_id]);
        }

        return $empresa;
    }

    protected function urlEmpresa(Empresa $empresa, string $caminho = ''): string
    {
        return "/api/conta/{$empresa->conta->external_id}/empresas/{$empresa->id}".$caminho;
    }
}
