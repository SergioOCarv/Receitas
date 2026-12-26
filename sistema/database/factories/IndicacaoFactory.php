<?php

namespace Database\Factories;

use App\Models\Indicacao;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<Indicacao>
 */
class IndicacaoFactory extends Factory
{
    protected $model = Indicacao::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'indicado_por_id' => User::factory(),
            'nome' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'situacao' => Indicacao::PENDENTE,
        ];
    }
}
