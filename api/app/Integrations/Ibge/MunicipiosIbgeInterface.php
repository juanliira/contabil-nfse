<?php

declare(strict_types=1);

namespace App\Integrations\Ibge;

/** Código IBGE do município (7 dígitos), exigido pela NFS-e nacional. */
interface MunicipiosIbgeInterface
{
    /** null quando não encontra (ou a fonte está fora do ar): a pessoa preenche à mão. */
    public function codigoPorNome(string $uf, string $municipio): ?string;
}
