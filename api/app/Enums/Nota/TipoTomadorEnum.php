<?php

declare(strict_types=1);

namespace App\Enums\Nota;

enum TipoTomadorEnum: string
{
    case CNPJ = 'cnpj';
    case CPF = 'cpf';

    public static function doDocumento(string $documento): self
    {
        return strlen($documento) === 11 ? self::CPF : self::CNPJ;
    }
}
