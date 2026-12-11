<?php

namespace Database\Factories;

use App\Models\Livro;
use App\Models\Receita;
use App\Support\TextoDeBusca;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Receita pronta, escrita pelo dono do livro (a menos que se informe outro autor_id).
 *
 * @extends Factory<Receita>
 */
class ReceitaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'livro_id' => Livro::factory(),
            'autor_id' => fn (array $atributos) => Livro::find($atributos['livro_id'])->dono_id,
            'situacao' => Receita::PRONTA,
            'titulo' => 'Bolo de cenoura',
            'porcoes' => '8 fatias',
            'tempo' => '50 min',
        ];
    }

    /** Com 3 ingredientes e 2 passos. */
    public function comIngredientes(): static
    {
        return $this->afterCreating(function (Receita $receita) {
            foreach (['3 cenouras', '2 xícaras de açúcar', '3 ovos'] as $ordem => $texto) {
                $receita->ingredientes()->create([
                    'ordem' => $ordem,
                    'texto' => $texto,
                    'nome_busca' => TextoDeBusca::normalizar($texto),
                ]);
            }
            $receita->passos()->create(['ordem' => 0, 'texto' => 'Bata tudo no liquidificador.']);
            $receita->passos()->create(['ordem' => 1, 'texto' => 'Asse por 40 minutos.']);
        });
    }

    public function rascunho(): static
    {
        return $this->state(fn () => [
            'situacao' => Receita::RASCUNHO,
            'motivo_rascunho' => 'Não consegui ler o link.',
        ]);
    }

    /** "Autor removido": a pessoa excluiu a conta. */
    public function semAutor(): static
    {
        return $this->state(fn () => ['autor_id' => null]);
    }
}
