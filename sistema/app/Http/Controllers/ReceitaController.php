<?php

namespace App\Http\Controllers;

use App\Acoes\SalvarFotoReceita;
use App\Acoes\SalvarReceita;
use App\Http\Requests\ReceitaRequest;
use App\Models\Livro;
use App\Models\Receita;
use App\Models\Tipo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
            'status' => $request->session()->get('status'),
        ]);
    }

    /** Formulário de receita nova (passo 32). O mesmo formulário edita (passo 34). */
    public function create(): Response
    {
        return Inertia::render('receitas/Formulario', ['receita' => null]);
    }

    /**
     * Cria a receita à mão no livro padrão. A foto é preparada antes: se ela for recusada,
     * nada é gravado.
     */
    public function store(ReceitaRequest $request, SalvarReceita $salvar, SalvarFotoReceita $salvarFoto): RedirectResponse
    {
        $usuario = $request->user();
        $livro = $this->livroDeDestino($usuario);
        Gate::authorize('adicionarReceita', $livro);

        $foto = $request->hasFile('foto') ? $salvarFoto->preparar($request->file('foto')) : null;

        $receita = new Receita;
        $receita->forceFill(['livro_id' => $livro->id, 'autor_id' => $usuario->id, 'situacao' => Receita::PRONTA]);
        $salvar->executar($receita, $request->validated());

        if ($foto) {
            $salvarFoto->gravar($receita, $foto);
        }

        // A tela da receita chega no passo 33; até lá, volta para a lista.
        return to_route('receitas.index')->with('status', 'Receita criada.');
    }

    /** O livro padrão, se a pessoa ainda participa dele; senão, o livro pessoal. */
    private function livroDeDestino(User $usuario): Livro
    {
        $padrao = $usuario->livroPadrao;

        return $padrao && $padrao->temMembro($usuario) ? $padrao : $usuario->livroPessoal;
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
