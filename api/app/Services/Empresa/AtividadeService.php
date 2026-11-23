<?php

declare(strict_types=1);

namespace App\Services\Empresa;

use App\Data\Empresa\SalvarAtividadeData;
use App\Models\Atividade;
use App\Models\Empresa;
use App\Repositories\Empresa\Contracts\AtividadeRepositoryInterface;
use App\Services\Empresa\Contracts\AtividadeServiceInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

readonly class AtividadeService implements AtividadeServiceInterface
{
    public function __construct(private AtividadeRepositoryInterface $repositorio) {}

    public function listar(Empresa $empresa): Collection
    {
        return $this->repositorio->listar($empresa);
    }

    public function criar(Empresa $empresa, SalvarAtividadeData $dados): Atividade
    {
        return DB::transaction(function () use ($empresa, $dados): Atividade {
            $primeira = !$empresa->atividades()->exists();

            return $this->repositorio->criar($empresa, [...$this->colunas($dados), 'padrao' => $primeira]);
        });
    }

    public function atualizar(Empresa $empresa, int $id, SalvarAtividadeData $dados): Atividade
    {
        return $this->repositorio->atualizar($this->repositorio->buscar($empresa, $id), $this->colunas($dados));
    }

    public function remover(Empresa $empresa, int $id): void
    {
        DB::transaction(function () use ($empresa, $id): void {
            $atividade = $this->repositorio->buscar($empresa, $id);
            $eraPadrao = $atividade->padrao;
            $this->repositorio->remover($atividade);

            if ($eraPadrao && ($outra = $this->repositorio->primeiraQueNaoE($empresa, $id)) !== null) {
                $this->repositorio->tornarPadrao($outra);
            }
        });
    }

    public function tornarPadrao(Empresa $empresa, int $id): Atividade
    {
        $atividade = $this->repositorio->buscar($empresa, $id);
        $this->repositorio->tornarPadrao($atividade);

        return $atividade->refresh();
    }

    /** @return array<string, mixed> */
    private function colunas(SalvarAtividadeData $dados): array
    {
        return [
            'codigo_tributacao_nacional' => $dados->codigoTributacaoNacional,
            'item_lista_servico' => $dados->itemListaServico,
            'cnae' => $dados->cnae,
            'nbs' => $dados->nbs,
            'descricao' => $dados->descricao,
        ];
    }
}
