<?php

namespace Database\Factories;

use App\Enums\Conta\StatusContaEnum;
use App\Models\Conta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conta>
 */
class ContaFactory extends Factory
{
    protected $model = Conta::class;

    public function definition(): array
    {
        return [
            'nome' => 'Contabilidade '.fake()->lastName(),
            'status' => StatusContaEnum::ATIVA,
        ];
    }

    public function suspensa(): static
    {
        return $this->state(fn () => ['status' => StatusContaEnum::SUSPENSA]);
    }
}
