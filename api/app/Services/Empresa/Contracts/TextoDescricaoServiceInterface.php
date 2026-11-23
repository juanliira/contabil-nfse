<?php

declare(strict_types=1);

namespace App\Services\Empresa\Contracts;

use App\Data\Empresa\SalvarTextoDescricaoData;
use App\Exceptions\Empresa\RegistroDaEmpresaNaoEncontradoException;
use App\Models\Empresa;
use App\Models\TextoDescricao;
use Illuminate\Support\Collection;

interface TextoDescricaoServiceInterface
{
    /** Variáveis aceitas no texto; trocadas pelo valor na hora de emitir (Etapa 4). */
    public const array VARIAVEIS = ['{mes}', '{ano}', '{mes_anterior}', '{competencia}'];

    /** @return Collection<int, TextoDescricao> */
    public function listar(Empresa $empresa): Collection;

    public function criar(Empresa $empresa, SalvarTextoDescricaoData $dados): TextoDescricao;

    /**
     * @throws RegistroDaEmpresaNaoEncontradoException
     */
    public function atualizar(Empresa $empresa, int $id, SalvarTextoDescricaoData $dados): TextoDescricao;

    /**
     * @throws RegistroDaEmpresaNaoEncontradoException
     */
    public function remover(Empresa $empresa, int $id): void;
}
