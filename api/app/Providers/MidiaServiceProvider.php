<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Midia\ArquivoAApagarRepository;
use App\Repositories\Midia\Contracts\ArquivoAApagarRepositoryInterface;
use App\Services\Midia\Contracts\MidiaServiceInterface;
use App\Services\Midia\MidiaService;
use Illuminate\Support\ServiceProvider;

class MidiaServiceProvider extends ServiceProvider
{
    public array $bindings = [
        MidiaServiceInterface::class => MidiaService::class,
        ArquivoAApagarRepositoryInterface::class => ArquivoAApagarRepository::class,
    ];
}
