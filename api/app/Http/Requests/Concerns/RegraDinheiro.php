<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

trait RegraDinheiro
{
    /** Reais com até 2 casas, sem separador de milhar ("15000.00"). @return list<string> */
    protected function regraDinheiro(): array
    {
        return ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'];
    }
}
