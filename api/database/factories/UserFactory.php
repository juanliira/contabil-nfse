<?php

namespace Database\Factories;

use App\Enums\Permissao\PapelEnum;
use App\Enums\Usuario\StatusUsuarioEnum;
use App\Enums\Usuario\TipoUsuarioEnum;
use App\Models\Conta;
use App\Models\User;
use App\Services\Permissao\Contracts\PapelServiceInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'conta_id' => Conta::factory(),
            'tipo' => TipoUsuarioEnum::CLIENTE,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'telefone' => null,
            'status' => StatusUsuarioEnum::ATIVO,
            'remember_token' => Str::random(10),
        ];
    }

    public function naoVerificado(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function convidado(): static
    {
        return $this->state(fn () => [
            'status' => StatusUsuarioEnum::CONVIDADO,
            'password' => null,
            'email_verified_at' => null,
        ]);
    }

    public function inativo(): static
    {
        return $this->state(fn () => ['status' => StatusUsuarioEnum::INATIVO]);
    }

    /** Duas etapas já ativas, com um segredo novo (os testes leem `totp_segredo` para gerar o código). */
    public function comDuasEtapas(): static
    {
        return $this->state(fn () => [
            'totp_segredo' => app(Google2FA::class)->generateSecretKey(),
            'totp_confirmado_em' => now(),
            'codigos_recuperacao' => [],
        ]);
    }

    public function semDuasEtapas(): static
    {
        return $this->state(fn () => [
            'totp_segredo' => null,
            'totp_confirmado_em' => null,
            'codigos_recuperacao' => null,
        ]);
    }

    /**
     * Define o lado (escritório ou cliente) pelo papel, cria os papéis padrão da
     * conta (se faltarem) e atribui o papel.
     */
    public function comPapel(PapelEnum $papel): static
    {
        return $this->state(fn () => ['tipo' => $papel->tipoUsuario()])
            ->afterCreating(function (User $usuario) use ($papel): void {
                $papelService = app(PapelServiceInterface::class);
                $papelService->criarPapeisPadrao($usuario->conta);
                $papelService->atribuir($usuario, $papel);
            });
    }
}
