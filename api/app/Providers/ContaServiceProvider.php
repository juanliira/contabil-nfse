<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Conta\ContaRepository;
use App\Repositories\Conta\Contracts\ContaRepositoryInterface;
use App\Services\Conta\ContaService;
use App\Services\Conta\Contracts\ContaServiceInterface;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use App\Services\Permissao\PapelService;
use Illuminate\Support\ServiceProvider;

class ContaServiceProvider extends ServiceProvider
{
    public array $bindings = [
        ContaRepositoryInterface::class => ContaRepository::class,
        ContaServiceInterface::class => ContaService::class,
        PapelServiceInterface::class => PapelService::class,
    ];
}
