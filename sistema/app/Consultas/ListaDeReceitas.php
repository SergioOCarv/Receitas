<?php

namespace App\Consultas;

use App\Models\Receita;
use App\Models\Tipo;
use App\Models\User;
use App\Support\TextoDeBusca;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A consulta da lista de receitas, num lugar só. Parte sempre dos livros de que a pessoa
 * participa; busca e filtros só apertam esse conjunto, nunca o trocam.
 */
final class ListaDeReceitas
{
    private const MAXIMO_DE_PALAVRAS = 6;

    /**
     * Os filtros somam uns com os outros (P49).
     *
     * @param  array{busca?: string, tipo?: string, favoritas?: bool, rascunhos?: bool}  $filtros
     */
    public function para(User $usuario, array $filtros): Builder
    {
        $consulta = $this->visiveis($usuario)
            ->with('tipos:id,slug,nome')
            ->withExists(['favoritadaPor as favorita' => fn ($quem) => $quem->whereKey($usuario->id)])
            ->latest()
            ->latest('id');

        $this->buscar($consulta, $filtros['busca'] ?? '');

        if ($tipo = $filtros['tipo'] ?? '') {
            $consulta->whereHas('tipos', fn (Builder $tipos) => $tipos->where('slug', $tipo));
        }
        if ($filtros['favoritas'] ?? false) {
            $consulta->whereHas('favoritadaPor', fn (Builder $quem) => $quem->whereKey($usuario->id));
        }
        if ($filtros['rascunhos'] ?? false) {
            $consulta->where('situacao', Receita::RASCUNHO);
        }

        return $consulta;
    }

    /**
     * O que há para filtrar: os tipos com alguma receita, na ordem da lista fixa (P50), e
     * se existe rascunho. Não muda com o que já está filtrado.
     *
     * @return array{tipos: list<array{slug: string, nome: string}>, rascunhos: bool}
     */
    public function chips(User $usuario): array
    {
        $emUso = DB::table('receita_tipo')
            ->whereIn('receita_id', $this->visiveis($usuario)->select('id'))
            ->select('tipo_id');

        return [
            'tipos' => Tipo::query()->whereIn('id', $emUso)->orderBy('ordem')->get(['slug', 'nome'])->toArray(),
            'rascunhos' => $this->visiveis($usuario)->where('situacao', Receita::RASCUNHO)->exists(),
        ];
    }

    /** As receitas dos livros da pessoa, fora as da lixeira. */
    private function visiveis(User $usuario): Builder
    {
        return Receita::query()->whereIn('livro_id', $usuario->livrosQueParticipa()->select('livros.id'));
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
