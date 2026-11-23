<?php

declare(strict_types=1);

namespace App\Services\Empresa;

use App\Data\Empresa\SalvarTextoDescricaoData;
use App\Models\Empresa;
use App\Models\TextoDescricao;
use App\Repositories\Empresa\Contracts\TextoDescricaoRepositoryInterface;
use App\Services\Empresa\Contracts\TextoDescricaoServiceInterface;
use Illuminate\Support\Collection;

readonly class TextoDescricaoService implements TextoDescricaoServiceInterface
{
    public function __construct(private TextoDescricaoRepositoryInterface $repositorio) {}

    public function listar(Empresa $empresa): Collection
    {
        return $this->repositorio->listar($empresa);
    }

    public function criar(Empresa $empresa, SalvarTextoDescricaoData $dados): TextoDescricao
    {
        return $this->repositorio->criar($empresa, ['titulo' => $dados->titulo, 'texto' => $dados->texto]);
    }

    public function atualizar(Empresa $empresa, int $id, SalvarTextoDescricaoData $dados): TextoDescricao
    {
        return $this->repositorio->atualizar($this->repositorio->buscar($empresa, $id), ['titulo' => $dados->titulo, 'texto' => $dados->texto]);
    }

    public function remover(Empresa $empresa, int $id): void
    {
        $this->repositorio->remover($this->repositorio->buscar($empresa, $id));
    }
}
