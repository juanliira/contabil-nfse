<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Legal\AceiteLegalService;
use App\Services\Legal\Contracts\AceiteLegalServiceInterface;
use Illuminate\Support\ServiceProvider;

/** Aceite dos Termos de Uso e da Política de Privacidade (LGPD). */
class LegalServiceProvider extends ServiceProvider
{
    public array $bindings = [
        AceiteLegalServiceInterface::class => AceiteLegalService::class,
    ];
}
