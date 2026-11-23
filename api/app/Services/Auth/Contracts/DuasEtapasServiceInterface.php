<?php

declare(strict_types=1);

namespace App\Services\Auth\Contracts;

use App\Exceptions\Auth\CodigoDuasEtapasInvalidoException;
use App\Exceptions\Auth\OperacaoDuasEtapasNaoPermitidaException;
use App\Models\User;

interface DuasEtapasServiceInterface
{
    /**
     * Gera um segredo novo, ainda não ativo, e devolve o que o autenticador precisa.
     *
     * @return array{segredo: string, uri: string}
     *
     * @throws OperacaoDuasEtapasNaoPermitidaException
     */
    public function iniciarConfiguracao(User $usuario): array;

    /**
     * Ativa com o primeiro código certo e devolve os códigos de recuperação (só desta vez).
     *
     * @return list<string>
     *
     * @throws CodigoDuasEtapasInvalidoException
     * @throws OperacaoDuasEtapasNaoPermitidaException
     */
    public function confirmarConfiguracao(User $usuario, #[\SensitiveParameter] string $codigo): array;

    /**
     * Confere um código do autenticador (sem repetir passo já usado) ou um código de
     * recuperação (que é consumido).
     */
    public function verificarCodigo(User $usuario, #[\SensitiveParameter] string $codigo): bool;

    /**
     * @return list<string>
     *
     * @throws OperacaoDuasEtapasNaoPermitidaException
     */
    public function gerarNovosCodigosRecuperacao(User $usuario): array;

    /**
     * @throws OperacaoDuasEtapasNaoPermitidaException
     */
    public function desativar(User $usuario): void;
}
