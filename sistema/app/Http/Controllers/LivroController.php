<?php

namespace App\Http\Controllers;

use App\Acoes\ApagarLivro;
use App\Consultas\ListaDeReceitas;
use App\Http\Requests\LivroRequest;
use App\Models\Livro;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** "Meus livros" e a tela de cada livro (passo 44). A permissão de cada ação está na rota. */
class LivroController extends Controller
{
    /** Quantas bolinhas a linha de um livro mostra. */
    private const BOLINHAS = 3;

    public function index(Request $request, ListaDeReceitas $lista): Response
    {
        $usuario = $request->user();
        $livros = Livro::query()
            ->whereKey(array_column($lista->livros($usuario), 'id'))
            ->with('dono', 'membros')
            ->withCount('receitas')
            ->get()
            ->keyBy('id');

        return Inertia::render('livros/Lista', [
            // A ordem e o "Meu livro" vêm do mesmo lugar que o seletor da lista.
            'livros' => collect($lista->livros($usuario))->map(function (array $item) use ($livros, $usuario) {
                $livro = $livros[$item['id']];
                $pessoas = collect([$livro->dono])->concat($livro->membros);

                return [
                    ...$item,
                    'pessoal' => $livro->e_pessoal,
                    'receitas' => $livro->receitas_count,
                    'quantasPessoas' => $pessoas->count(),
                    'pessoas' => $pessoas->take(self::BOLINHAS)->map($this->pessoa(...))->all(),
                    'donoNome' => $livro->dono->is($usuario) ? null : $livro->dono->name,
                ];
            })->all(),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(LivroRequest $request): RedirectResponse
    {
        $livro = $request->user()->livros()->create(['nome' => $request->validated('nome'), 'e_pessoal' => false]);

        return to_route('livros.show', $livro)->with('status', 'Livro criado.');
    }

    /** Todos veem quem está no livro; os e-mails, só o dono. */
    public function show(Request $request, Livro $livro): Response
    {
        $souODono = $livro->dono->is($request->user());

        return Inertia::render('livros/Livro', [
            'livro' => [
                'id' => $livro->id,
                'nome' => $livro->e_pessoal ? 'Meu livro' : $livro->nome,
                'pessoal' => $livro->e_pessoal,
                'receitas' => $livro->receitas()->count(),
            ],
            // O dono primeiro; depois os membros, do mais antigo ao mais novo.
            'pessoas' => collect([$livro->dono])->concat($livro->membros)->map(fn (User $pessoa) => [
                ...$this->pessoa($pessoa),
                'dono' => $pessoa->is($livro->dono),
                ...($souODono ? ['email' => $pessoa->email] : []),
            ])->all(),
            'pode' => [
                'renomear' => Gate::allows('renomear', $livro),
                'apagar' => Gate::allows('apagar', $livro),
                'gerenciarMembros' => Gate::allows('gerenciarMembros', $livro),
                'sair' => Gate::allows('sair', $livro),
            ],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(LivroRequest $request, Livro $livro): RedirectResponse
    {
        $livro->update(['nome' => $request->validated('nome')]);

        return to_route('livros.show', $livro)->with('status', 'Livro renomeado.');
    }

    public function confirmarApagar(Livro $livro): Response
    {
        return Inertia::render('livros/Apagar', [
            'livro' => ['id' => $livro->id, 'nome' => $livro->nome],
            'comAutor' => $livro->receitas()->whereNotNull('autor_id')->count(),
            'semAutor' => $livro->receitas()->whereNull('autor_id')->count(),
        ]);
    }

    public function destroy(Livro $livro, ApagarLivro $apagar): RedirectResponse
    {
        $apagar->executar($livro);

        return to_route('livros.index')->with('status', 'Livro apagado.');
    }

    /** O que a bolinha precisa. */
    private function pessoa(User $pessoa): array
    {
        return [
            'id' => $pessoa->id,
            'nome' => $pessoa->name,
            'foto' => $pessoa->foto ? Storage::disk('public')->url($pessoa->foto) : null,
        ];
    }
}
