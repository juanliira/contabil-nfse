<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Auth\Contracts\DuasEtapasServiceInterface;
use App\Services\Auth\Contracts\JwtServiceInterface;
use App\Services\Auth\Contracts\LoginServiceInterface;
use App\Services\Auth\Contracts\ReautenticacaoServiceInterface;
use App\Services\Auth\Contracts\RedefinicaoSenhaServiceInterface;
use App\Services\Auth\Contracts\VerificacaoEmailServiceInterface;
use App\Services\Auth\DuasEtapasService;
use App\Services\Auth\JwtService;
use App\Services\Auth\LoginService;
use App\Services\Auth\ReautenticacaoService;
use App\Services\Auth\RedefinicaoSenhaService;
use App\Services\Auth\VerificacaoEmailService;
use Illuminate\Support\ServiceProvider;

class AuthDominioServiceProvider extends ServiceProvider
{
    public array $bindings = [
        JwtServiceInterface::class => JwtService::class,
        VerificacaoEmailServiceInterface::class => VerificacaoEmailService::class,
        RedefinicaoSenhaServiceInterface::class => RedefinicaoSenhaService::class,
        DuasEtapasServiceInterface::class => DuasEtapasService::class,
        LoginServiceInterface::class => LoginService::class,
        ReautenticacaoServiceInterface::class => ReautenticacaoService::class,
    ];
}
