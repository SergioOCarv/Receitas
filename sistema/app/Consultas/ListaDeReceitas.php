<?php

namespace App\Consultas;

use App\Models\Receita;
use App\Models\User;
use App\Support\TextoDeBusca;
use Illuminate\Database\Eloquent\Builder;

/**
 * A consulta da lista de receitas, num lugar só. Parte sempre dos livros de que a pessoa
 * participa; busca e filtros só apertam esse conjunto, nunca o trocam.
 */
final class ListaDeReceitas
{
    private const MAXIMO_DE_PALAVRAS = 6;

    /** @param  array{busca?: ?string}  $filtros */
    public function para(User $usuario, array $filtros): Builder
    {
        $consulta = Receita::query()
            ->whereIn('livro_id', $usuario->livrosQueParticipa()->select('livros.id'))
            ->with('tipos:id,slug,nome')
            ->withExists(['favoritadaPor as favorita' => fn ($quem) => $quem->whereKey($usuario->id)])
            ->latest()
            ->latest('id');

        $this->buscar($consulta, $filtros['busca'] ?? '');

        return $consulta;
    }

    /** Cada palavra precisa estar no título ou em algum ingrediente. */
    private function buscar(Builder $consulta, string $busca): void
    {
        $palavras = array_filter(explode(' ', TextoDeBusca::normalizar($busca)), fn (string $p) => $p !== '');

        foreach (array_slice($palavras, 0, self::MAXIMO_DE_PALAVRAS) as $palavra) {
            // O "%" e o "_" digitados são texto comum. O "!" é declarado como escape porque
            // o SQLite dos testes não tem um padrão, e o do MariaDB é outro.
            $trecho = '%' . strtr($palavra, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

            $consulta->where(fn (Builder $onde) => $onde
                ->whereRaw("titulo_busca like ? escape '!'", [$trecho])
                ->orWhereHas('ingredientes', fn (Builder $ingrediente) => $ingrediente
                    ->whereRaw("nome_busca like ? escape '!'", [$trecho])));
        }
    }
}
