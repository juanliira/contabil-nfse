<?php

declare(strict_types=1);

namespace App\Integrations\Cnpj;

use App\Exceptions\Empresa\ConsultaCnpjIndisponivelException;

/** Consulta pública de CNPJ (ESPECIFICACAO §9). Nos testes, um adaptador falso. */
interface ConsultaCnpjInterface
{
    /**
     * @return ?DadosCnpj null quando o CNPJ não existe na base pública
     *
     * @throws ConsultaCnpjIndisponivelException
     */
    public function consultar(string $cnpj): ?DadosCnpj;
}
