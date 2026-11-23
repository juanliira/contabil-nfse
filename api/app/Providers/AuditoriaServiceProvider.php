<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Auditoria\Contracts\AuditoriaRepositoryInterface;
use App\Services\Auditoria\AuditoriaService;
use App\Services\Auditoria\Contracts\AuditoriaServiceInterface;
use Illuminate\Support\ServiceProvider;

/** Log de auditoria da conta (ESPECIFICACAO §4.5). */
class AuditoriaServiceProvider extends ServiceProvider
{
    public array $bindings = [
        AuditoriaRepositoryInterface::class => AuditoriaRepository::class,
        AuditoriaServiceInterface::class => AuditoriaService::class,
    ];
}
