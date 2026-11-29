<?php

namespace Database\Factories;

use App\Models\Convite;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<Convite>
 */
class ConviteFactory extends Factory
{
    protected $model = Convite::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nome' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'token_hash' => Convite::hashDo(Str::random(64)),
            'convidado_por_id' => User::factory()->admin(),
            'expira_em' => now()->addDays(Convite::DIAS_DE_VALIDADE),
        ];
    }

    public function vencido(): static
    {
        return $this->state(fn () => ['expira_em' => now()->subDay()]);
    }

    public function aceito(): static
    {
        return $this->state(fn () => ['usado_em' => now()]);
    }

    public function cancelado(): static
    {
        return $this->state(fn () => ['cancelado_em' => now()]);
    }
}
