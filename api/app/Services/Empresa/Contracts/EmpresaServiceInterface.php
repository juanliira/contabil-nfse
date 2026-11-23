<?php

declare(strict_types=1);

namespace App\Services\Empresa\Contracts;

use App\Data\Empresa\SalvarEmpresaData;
use App\Exceptions\Empresa\CnpjEmpresaEmUsoException;
use App\Exceptions\Empresa\ConsultaCnpjIndisponivelException;
use App\Exceptions\Empresa\EmpresaNaoEncontradaException;
use App\Exceptions\Empresa\OperacaoEmpresaNaoPermitidaException;
use App\Integrations\Cnpj\DadosCnpj;
use App\Models\Conta;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EmpresaServiceInterface
{
    /** @param  array{busca?: ?string, ativa?: ?bool}  $filtros */
    public function listar(User $usuario, array $filtros, int $pagina, int $porPagina): LengthAwarePaginator;

    /**
     * @throws EmpresaNaoEncontradaException fora do recorte da pessoa
     */
    public function buscar(User $usuario, int $id): Empresa;

    /**
     * @throws ConsultaCnpjIndisponivelException
     */
    public function consultarCnpj(string $cnpj): ?DadosCnpj;

    /**
     * @throws CnpjEmpresaEmUsoException
     */
    public function criar(Conta $conta, SalvarEmpresaData $dados): Empresa;

    /**
     * @throws CnpjEmpresaEmUsoException
     */
    public function atualizar(Empresa $empresa, SalvarEmpresaData $dados): Empresa;

    public function definirAtiva(Empresa $empresa, bool $ativa): Empresa;

    /**
     * Lista final de clientes que enxergam a empresa (só usuários do tipo cliente da conta).
     *
     * @param  list<int>  $usuarioIds
     *
     * @throws OperacaoEmpresaNaoPermitidaException
     */
    public function definirClientes(Empresa $empresa, array $usuarioIds): Empresa;

    /**
     * O que falta para a empresa poder emitir (RN1). Vazio = pronta.
     *
     * @return list<array{codigo: string, mensagem: string}>
     */
    public function pendencias(Empresa $empresa): array;
}
