<?php

namespace Database\Factories;

use App\Models\Livro;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Livro>
 */
class LivroFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => 'Meu livro',
            'dono_id' => User::factory(),
            'e_pessoal' => true,
        ];
    }

    /** Livro compartilhado (os membros entram com ->membros()->attach()). */
    public function compartilhado(): static
    {
        return $this->state(fn () => ['nome' => 'Livro da família', 'e_pessoal' => false]);
    }
}
