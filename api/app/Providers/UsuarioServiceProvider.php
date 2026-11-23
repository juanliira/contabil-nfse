<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\User\Contracts\UserRepositoryInterface;
use App\Repositories\User\UserRepository;
use App\Services\Usuario\Contracts\UsuarioServiceInterface;
use App\Services\Usuario\UsuarioService;
use Illuminate\Support\ServiceProvider;

class UsuarioServiceProvider extends ServiceProvider
{
    public array $bindings = [
        UserRepositoryInterface::class => UserRepository::class,
        UsuarioServiceInterface::class => UsuarioService::class,
    ];
}
