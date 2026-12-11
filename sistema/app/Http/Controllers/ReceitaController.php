<?php

namespace App\Http\Controllers;

use App\Models\Receita;
use App\Models\Tipo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ReceitaController extends Controller
{
    private const POR_PAGINA = 40;

    /**
     * Lista das receitas dos livros de que a pessoa participa, a mais recente primeiro
     * (passo 31). "Ver mais" pede a página seguinte, que o Inertia junta ao fim da lista.
     */
    public function index(Request $request): Response
    {
        $usuario = $request->user();

        $pagina = Receita::query()
            ->whereIn('livro_id', $usuario->livrosQueParticipa()->select('livros.id'))
            ->with('tipos:id,slug,nome')
            ->withExists(['favoritadaPor as favorita' => fn ($quem) => $quem->whereKey($usuario->id)])
            ->latest()
            ->latest('id')
            ->paginate(self::POR_PAGINA);

        return Inertia::render('receitas/Lista', [
            'receitas' => Inertia::merge(fn () => $pagina->getCollection()->map($this->itemDaLista(...))->all()),
            'proxima' => $pagina->hasMorePages() ? $pagina->currentPage() + 1 : null,
        ]);
    }

    /** Só o que a linha da lista mostra vai para o navegador. */
    private function itemDaLista(Receita $receita): array
    {
        return [
            'id' => $receita->id,
            'titulo' => $receita->titulo,
            'rascunho' => $receita->situacao === Receita::RASCUNHO,
            'favorita' => (bool) $receita->favorita,
            'miniatura' => $receita->foto_miniatura ? Storage::disk('public')->url($receita->foto_miniatura) : null,
            'tipos' => $receita->tipos->map(fn (Tipo $tipo) => ['slug' => $tipo->slug, 'nome' => $tipo->nome])->all(),
        ];
    }
}
