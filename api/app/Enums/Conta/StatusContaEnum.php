<?php

declare(strict_types=1);

namespace App\Enums\Conta;

enum StatusContaEnum: string
{
    case ATIVA = 'ativa';
    case SUSPENSA = 'suspensa';
}
