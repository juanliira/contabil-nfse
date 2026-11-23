<?php

declare(strict_types=1);

namespace App\Enums\Empresa;

/** Anexos do Simples Nacional que tributam serviços (LC 123/2006). */
enum AnexoSimplesEnum: string
{
    case III = 'III';
    case IV = 'IV';
    case V = 'V';

    public function rotulo(): string
    {
        return "Anexo {$this->value}";
    }
}
