<?php

namespace App\Consultas;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\Tipo;
use App\Models\User;
use App\Support\TextoDeBusca;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
     * @param  array{busca?: string, tipo?: string, favoritas?: bool, rascunhos?: bool, cursiva?: bool, livro?: ?int}  $filtros
     */
    public function para(User $usuario, array $filtros): Builder
    {
        $consulta = $this->visiveis($usuario, $filtros['livro'] ?? null)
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
        if ($filtros['cursiva'] ?? false) {
            $consulta->where('letra_cursiva', true);
        }

        return $consulta;
    }

    /**
     * Os livros da pessoa, para o seletor: o pessoal primeiro, depois os outros por nome.
     *
     * @return list<array{id: int, nome: string}>
     */
    public function livros(User $usuario): array
    {
        $pessoal = fn (Livro $livro) => $livro->e_pessoal && (int) $livro->dono_id === (int) $usuario->id;

        return $usuario->livrosQueParticipa()->get()
            // Sem acento na comparação: "Árvore" fica no A, não depois do Z.
            ->sortBy(fn (Livro $livro) => [$pessoal($livro) ? 0 : 1, Str::lower(Str::ascii($livro->nome)), $livro->id])
            ->map(fn (Livro $livro) => ['id' => $livro->id, 'nome' => $pessoal($livro) ? 'Meu livro' : $livro->nome])
            ->values()
            ->all();
    }

    /**
     * O que há para filtrar: os tipos com alguma receita, na ordem da lista fixa (P50), e
     * quantos rascunhos existem e se há receita em letra cursiva. Não muda com o que já está filtrado.
     *
     * @return array{tipos: list<array{slug: string, nome: string}>, rascunhos: int, cursiva: bool}
     */
    public function chips(User $usuario, ?int $livro = null): array
    {
        $emUso = DB::table('receita_tipo')
            ->whereIn('receita_id', $this->visiveis($usuario, $livro)->select('id'))
            ->select('tipo_id');

        return [
            'tipos' => Tipo::query()->whereIn('id', $emUso)->orderBy('ordem')->get(['slug', 'nome'])->toArray(),
            'rascunhos' => $this->visiveis($usuario, $livro)->where('situacao', Receita::RASCUNHO)->count(),
            'cursiva' => $this->visiveis($usuario, $livro)->where('letra_cursiva', true)->exists(),
        ];
    }

    /** As receitas dos livros da pessoa (ou só as de um deles), fora as da lixeira. */
    private function visiveis(User $usuario, ?int $livro): Builder
    {
        return Receita::query()
            ->whereIn('livro_id', $usuario->livrosQueParticipa()->select('livros.id'))
            ->when($livro, fn (Builder $receitas) => $receitas->where('livro_id', $livro));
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
