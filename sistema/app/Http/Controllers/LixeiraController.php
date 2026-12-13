<?php

namespace App\Http\Controllers;

use App\Models\Receita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Apagadas recentemente" (P47, passo 34a). A permissão de cada receita é conferida na rota.
 */
class LixeiraController extends Controller
{
    /** O que a pessoa pode restaurar: o que ela escreveu e, sem autor, o que está nos livros dela. */
    public function index(Request $request): Response
    {
        $usuario = $request->user();

        $receitas = Receita::onlyTrashed()
            ->where('apagada_em', '>', now()->subDays(Receita::DIAS_NA_LIXEIRA))
            ->where(fn ($quem) => $quem
                ->where('autor_id', $usuario->id)
                ->orWhere(fn ($orfa) => $orfa
                    ->whereNull('autor_id')
                    ->whereIn('livro_id', $usuario->livros()->select('id'))))
            ->with('tipos:id,slug,nome')
            ->latest('apagada_em')
            ->latest('id')
            ->get();

        return Inertia::render('conta/Apagadas', [
            'receitas' => $receitas->map(fn (Receita $receita) => [
                'id' => $receita->id,
                'titulo' => $receita->titulo,
                'miniatura' => $receita->foto_miniatura ? Storage::disk('public')->url($receita->foto_miniatura) : null,
                'tipo' => $receita->tipoPrincipal()?->slug,
                'dias' => $receita->diasNaLixeira(),
            ])->all(),
            'status' => $request->session()->get('status'),
        ]);
    }

    /** Volta para o livro em que estava; quem saiu dele recebe a receita no livro pessoal. */
    public function restaurar(Request $request, Receita $receita): RedirectResponse
    {
        $usuario = $request->user();
        $aviso = 'Receita restaurada.';

        if (! $receita->livro->temMembro($usuario)) {
            $receita->forceFill(['livro_id' => $usuario->livroPessoal->id]);
            $aviso = 'Voltou para o seu livro pessoal.';
        }
        $receita->restore();

        // Volta para onde a pessoa estava: a lixeira ou o "Desfazer" da lista.
        return back()->with('status', $aviso);
    }

    public function confirmarDeVez(Receita $receita): Response
    {
        return Inertia::render('receitas/Apagar', [
            'receita' => [
                'id' => $receita->id,
                'titulo' => $receita->titulo,
                'miniatura' => $receita->foto_miniatura ? Storage::disk('public')->url($receita->foto_miniatura) : null,
                'tipo' => $receita->tipoPrincipal()?->slug,
            ],
            'deVez' => true,
        ]);
    }

    /** Sai do banco e do disco. */
    public function apagarDeVez(Receita $receita): RedirectResponse
    {
        $receita->prune();

        return to_route('conta.apagadas')->with('status', 'Receita apagada de vez.');
    }
}
