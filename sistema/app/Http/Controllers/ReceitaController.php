<?php

namespace App\Http\Controllers;

use App\Acoes\CopiarReceita;
use App\Acoes\GuardarFotosOriginais;
use App\Acoes\SalvarFotoReceita;
use App\Acoes\SalvarReceita;
use App\Consultas\Leituras;
use App\Consultas\ListaDeReceitas;
use App\Http\Requests\ReceitaRequest;
use App\Models\FotoOriginal;
use App\Models\Livro;
use App\Models\PaginaDoPedido;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\Tipo;
use App\Models\User;
use App\Support\LivroDaPessoa;
use App\Support\PartesDosIngredientes;
use App\Support\Tipos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ReceitaController extends Controller
{
    private const POR_PAGINA = 40;

    private const PAGINAS_JUNTAS = 50;

    /**
     * Lista das receitas dos livros de que a pessoa participa, a mais recente primeiro
     * (passo 31). "Ver mais" pede a página seguinte, que o Inertia junta ao fim da lista.
     */
    public function index(Request $request, ListaDeReceitas $lista, Leituras $leituras): Response
    {
        $livros = $lista->livros($request->user());
        $filtros = $this->filtrosDaLista($request, $livros);
        // No "voltar" do celular (C-115), a tela pede de uma vez todas as páginas que já mostrava.
        $juntas = $request->hasHeader('X-Lista-Inteira') ? min(max(1, $request->integer('page', 1)), self::PAGINAS_JUNTAS) : 1;
        $pagina = $lista->para($request->user(), $filtros)->paginate(self::POR_PAGINA * $juntas, page: $juntas > 1 ? 1 : null);

        return Inertia::render('receitas/Lista', [
            'receitas' => Inertia::merge(fn () => $pagina->getCollection()->map($this->itemDaLista(...))->all()),
            'proxima' => $pagina->hasMorePages() ? $pagina->currentPage() + $juntas : null,
            'filtros' => $filtros,
            'chips' => $lista->chips($request->user(), $filtros['livro']),
            'livros' => $livros,
            // Função: o "Ver mais" não pede este item, e o aviso não se gasta sem aparecer.
            'avisos' => fn () => [...$this->avisosDeLivro($request->user()), ...$leituras->avisosDeRepetidos($request->user())],
            // A tela pergunta de novo enquanto houver alguma.
            'lendo' => fn () => $leituras->emAndamento($request->user()),
            'status' => $request->session()->get('status'),
            // Logo depois de apagar, o aviso oferece "Desfazer".
            'desfazer' => $request->session()->get('desfazer'),
        ]);
    }

    /**
     * Busca, filtros e livro vêm no endereço (passos 39 a 41). Filtro que não existe, ou
     * livro de que a pessoa não participa, é ignorado.
     *
     * @param  list<array{id: int, nome: string}>  $livros  os da pessoa
     * @return array{busca: string, tipo: string, favoritas: bool, rascunhos: bool, cursiva: bool, livro: ?int}
     */
    private function filtrosDaLista(Request $request, array $livros): array
    {
        $validados = $request->validate(['busca' => ['nullable', 'string', 'max:100']]);
        $tipo = $request->query('tipo');

        return [
            'busca' => $validados['busca'] ?? '',
            'tipo' => is_string($tipo) && isset(Tipos::TODOS[$tipo]) ? $tipo : '',
            'favoritas' => $request->boolean('favoritas'),
            'rascunhos' => $request->boolean('rascunhos'),
            'cursiva' => $request->boolean('cursiva'),
            'livro' => LivroDaPessoa::doEndereco($request, $livros),
        ];
    }

    /**
     * "Ana pôs você no livro Família", uma vez só (P52).
     *
     * @return list<string>
     */
    private function avisosDeLivro(User $usuario): array
    {
        $novos = DB::table('livro_membros')
            ->join('livros', 'livros.id', '=', 'livro_membros.livro_id')
            ->join('users', 'users.id', '=', 'livros.dono_id')
            ->where('livro_membros.user_id', $usuario->id)
            ->whereNull('livro_membros.avisado_em')
            ->orderBy('livro_membros.id')
            ->get(['livro_membros.id', 'livros.nome as livro', 'users.name as dono']);

        if ($novos->isNotEmpty()) {
            DB::table('livro_membros')->whereIn('id', $novos->pluck('id'))->update(['avisado_em' => now()]);
        }

        return $novos->map(fn ($novo) => "{$novo->dono} pôs você no livro {$novo->livro}.")->all();
    }

    /**
     * Formulário de receita nova (passo 32). O mesmo formulário edita (passo 34). O livro já
     * vem escolhido: o do seletor da lista (`?livro=`) ou, sem ele, o padrão (P54).
     */
    public function create(Request $request, ListaDeReceitas $lista): Response
    {
        $livros = $lista->livros($request->user());

        return Inertia::render('receitas/Formulario', [
            'receita' => null,
            'livros' => $livros,
            'livroInicial' => LivroDaPessoa::doEndereco($request, $livros) ?? $request->user()->livroDeDestino()->id,
        ]);
    }

    /**
     * Cria a receita à mão, no livro escolhido ou, sem escolha, no padrão. A foto é preparada antes: se ela for recusada,
     * nada é gravado.
     */
    public function store(ReceitaRequest $request, SalvarReceita $salvar, SalvarFotoReceita $salvarFoto): RedirectResponse
    {
        $usuario = $request->user();
        $livro = $request->filled('livro_id') ? Livro::findOrFail($request->integer('livro_id')) : $usuario->livroDeDestino();
        Gate::authorize('adicionarReceita', $livro);

        $foto = $request->hasFile('foto') ? $salvarFoto->preparar($request->file('foto')) : null;

        $receita = new Receita;
        $receita->forceFill(['livro_id' => $livro->id, 'autor_id' => $usuario->id]);
        $this->definirSituacao($receita, $request->boolean('rascunho'));
        $salvar->executar($receita, $request->validated());

        if ($foto) {
            $salvarFoto->gravar($receita, $foto);
        }

        return to_route('receitas.show', $receita)->with('status', $request->boolean('rascunho') ? 'Rascunho salvo.' : 'Receita criada.');
    }

    /** A tela da receita (passo 33). Apagada ou de livro alheio: 404. */
    /** Das receitas guardadas no celular, as que a pessoa ainda pode ver (passo 67). As outras saem de lá. */
    public function guardadas(Request $request, ListaDeReceitas $lista): JsonResponse
    {
        $request->validate(['ids' => ['required', 'string', 'max:6000', 'regex:/^\d{1,18}(,\d{1,18}){0,299}$/']]);

        return response()->json([
            'ids' => $lista->para($request->user(), [])->whereKey(explode(',', $request->query('ids')))->get()->modelKeys(),
        ]);
    }

    public function show(Request $request, Receita $receita, ListaDeReceitas $lista): Response
    {
        Gate::authorize('ver', $receita);

        // O livro vem inteiro: as permissões abaixo usam o dono dele.
        $receita->load('tipos:id,slug,nome', 'ingredientes', 'passos', 'livro', 'autor:id,name');

        $livros = $lista->livros($request->user());

        return Inertia::render('receitas/Receita', [
            'receita' => [
                'id' => $receita->id,
                'titulo' => $receita->titulo,
                'descricao' => $receita->descricao,
                'porcoes' => $receita->porcoes,
                'tempo' => $receita->tempo,
                'foto' => $receita->foto ? Storage::disk('public')->url($receita->foto) : null,
                // Só link da web vira link na tela, mesmo que outra coisa tenha chegado ao banco.
                'linkOrigem' => preg_match('#^https?://#i', (string) $receita->link_origem) ? $receita->link_origem : null,
                'livro' => $receita->livro->nome,
                'autor' => $receita->autor?->name,
                'favorita' => $receita->favoritadaPor()->whereKey($request->user()->id)->exists(),
                'rascunho' => $receita->situacao === Receita::RASCUNHO,
                'motivo' => $receita->situacao === Receita::RASCUNHO ? $receita->motivo_rascunho : null,
                'lendo' => $receita->situacao === Receita::RASCUNHO && in_array($receita->pedido?->situacao, PedidoDeImportacao::EM_ANDAMENTO, true),
                // Lida de uma foto e ainda não conferida (P58). No rascunho, espera a pessoa completar.
                'conferir' => $receita->a_conferir && $receita->situacao === Receita::PRONTA ? $receita->duvidas ?? ['titulo' => false, 'trechos' => []] : null,
                'preparoIncompleto' => $receita->preparo_incompleto && $receita->situacao === Receita::PRONTA,
                'letraCursiva' => $receita->letra_cursiva,
                'tipos' => $this->tiposDe($receita),
                'ingredientes' => $receita->ingredientes->pluck('texto')->all(),
                'passos' => $receita->passos->pluck('texto')->all(),
            ],
            'pode' => [
                'editar' => $editar = Gate::allows('editar', $receita),
                'lerDeNovo' => $editar && $receita->podeSerLidaDeNovo(),
                'apagar' => Gate::allows('apagar', $receita),
                'tirarDoLivro' => Gate::allows('tirarDoLivro', $receita),
            ],
            'paginas' => Gate::allows('conferir', $receita) ? $this->paginasDe($receita) : [],
            'originais' => $receita->letra_cursiva && Gate::allows('verOriginal', $receita)
                ? $receita->fotosOriginais->map(fn (FotoOriginal $foto) => route('receitas.original', [$receita, $foto]))->all() : [],
            // Vazio esconde "Mover para outro livro".
            'livrosParaMover' => $this->livrosParaMover($request->user(), $receita, $livros),
            // Todos os da pessoa, para "Copiar para um livro meu".
            'livros' => $livros,
            'status' => $request->session()->get('status'),
        ]);
    }

    /** @return list<string> os endereços das fotos de que ela foi lida; some depois do "Conferi" */
    private function paginasDe(Receita $receita): array
    {
        if (! $receita->a_conferir && $receita->situacao !== Receita::RASCUNHO) {
            return [];
        }

        return $receita->pedido?->paginas->filter->pronta()
            ->map(fn (PaginaDoPedido $pagina) => route('receitas.pagina', [$receita, $pagina]))
            ->values()->all() ?? [];
    }

    /**
     * Só o autor move, para outro livro dele (a regra é a `ReceitaPolicy::mover`).
     *
     * @param  list<array{id: int, nome: string}>  $livros  os da pessoa
     * @return list<array{id: int, nome: string}>
     */
    private function livrosParaMover(User $usuario, Receita $receita, array $livros): array
    {
        if ((int) $receita->autor_id !== (int) $usuario->id) {
            return [];
        }

        return array_values(array_filter($livros, fn (array $livro) => $livro['id'] !== (int) $receita->livro_id));
    }

    /** Leva a receita para outro livro (passo 47). */
    public function mover(Request $request, Receita $receita): RedirectResponse
    {
        $destino = $this->destinoAutorizado($request, 'mover', $receita);

        $receita->forceFill(['livro_id' => $destino->id])->save();

        return to_route('receitas.show', $receita)->with('status', "Receita movida para {$destino->nome}");
    }

    /** Cópia independente, de quem copiou (passo 47a). */
    public function copiar(Request $request, Receita $receita, CopiarReceita $copiar): RedirectResponse
    {
        $destino = $this->destinoAutorizado($request, 'copiar', $receita);
        $copia = $copiar->executar($receita, $destino, $request->user());

        return to_route('receitas.show', $copia)->with('status', "Receita copiada para {$destino->nome}");
    }

    /** O livro escolhido. Livro alheio e livro que não existe recebem a mesma recusa. */
    private function destinoAutorizado(Request $request, string $acao, Receita $receita): Livro
    {
        $request->validate(['livro_id' => ['required', 'integer']], LivroDaPessoa::mensagens('livro_id'));

        $destino = Livro::find($request->integer('livro_id'));
        abort_if($destino === null, 403);
        Gate::authorize($acao, [$receita, $destino]);

        return $destino;
    }

    /** O formulário preenchido (passo 34). A permissão está na rota. */
    public function edit(Receita $receita): Response
    {
        $receita->load('tipos:id,slug,nome', 'ingredientes', 'passos');

        return Inertia::render('receitas/Formulario', [
            'receita' => [
                'id' => $receita->id,
                'titulo' => $receita->titulo,
                'descricao' => $receita->descricao,
                'porcoes' => $receita->porcoes,
                'tempo' => $receita->tempo,
                'linkOrigem' => $receita->link_origem,
                'tipos' => $receita->tipos->pluck('slug')->all(),
                'ingredientes' => PartesDosIngredientes::paraFormulario($receita->ingredientes->pluck('texto')),
                'passos' => $receita->passos->pluck('texto')->implode("\n"),
                'foto' => $receita->foto ? Storage::disk('public')->url($receita->foto) : null,
                // Nulo esconde a opção: não há foto da página para guardar.
                'letraCursiva' => $receita->letra_cursiva || $receita->temFotoOriginal() ? $receita->letra_cursiva : null,
            ],
        ]);
    }

    /** Uma foto nova troca a atual; sem foto nova, `tirar_foto` a apaga. */
    public function update(ReceitaRequest $request, Receita $receita, SalvarReceita $salvar, SalvarFotoReceita $salvarFoto, GuardarFotosOriginais $originais): RedirectResponse
    {
        $foto = $request->hasFile('foto') ? $salvarFoto->preparar($request->file('foto')) : null;

        // Sem o campo, a situação fica como está.
        if ($request->has('rascunho')) {
            $this->definirSituacao($receita, $request->boolean('rascunho'));
        }
        $receita->forceFill(['preparo_incompleto' => false]); // a pessoa viu os passos no formulário
        if ($request->has('letra_cursiva')) {
            // Sem foto da página não há o que guardar: só dá para desmarcar.
            $receita->letra_cursiva = $request->boolean('letra_cursiva') && ($receita->letra_cursiva || $receita->temFotoOriginal());
        }
        DB::transaction(function () use ($salvar, $originais, $receita, $request) {
            $salvar->executar($receita, $request->validated());
            $originais->acompanhar($receita);
        });

        if ($foto) {
            $salvarFoto->gravar($receita, $foto);
        } elseif ($request->boolean('tirar_foto')) {
            $salvarFoto->tirar($receita);
        }
        $receita->pedido?->apagarPaginasSemUso(); // o rascunho de uma foto virou receita

        return to_route('receitas.show', $receita)->with('status', $request->boolean('rascunho') ? 'Rascunho salvo.' : 'Alterações salvas.');
    }

    /** Tela "Apagar esta receita?" (P47). */
    public function confirmarApagar(Receita $receita): Response
    {
        return Inertia::render('receitas/Apagar', [
            'receita' => [
                'id' => $receita->id,
                'titulo' => $receita->titulo,
                'miniatura' => $receita->foto_miniatura ? Storage::disk('public')->url($receita->foto_miniatura) : null,
                'tipo' => $receita->tipoPrincipal()?->slug,
            ],
        ]);
    }

    /** Vai para a lixeira (`apagada_em`): ingredientes, passos e foto ficam. */
    public function destroy(Receita $receita): RedirectResponse
    {
        $receita->delete();

        return to_route('receitas.index')->with(['status' => 'Receita apagada', 'desfazer' => $receita->id]);
    }

    /** O dono do livro devolve a receita de um membro ao livro pessoal do autor (passo 46). */
    public function tirarDoLivro(Receita $receita): RedirectResponse
    {
        $receita->forceFill(['livro_id' => $receita->autor->livroPessoal->id])->save();

        return to_route('receitas.index')->with('status', 'Receita tirada do livro');
    }

    /** "Salvar rascunho" ou "Salvar como receita". O motivo do rascunho some quando ele vira receita. */
    private function definirSituacao(Receita $receita, bool $rascunho): void
    {
        $receita->forceFill($rascunho
            ? ['situacao' => Receita::RASCUNHO]
            : ['situacao' => Receita::PRONTA, 'motivo_rascunho' => null]);
    }

    /** Só o que a linha da lista mostra vai para o navegador. */
    private function itemDaLista(Receita $receita): array
    {
        return [
            'id' => $receita->id,
            'titulo' => $receita->titulo,
            'rascunho' => $receita->situacao === Receita::RASCUNHO,
            'letraCursiva' => $receita->letra_cursiva,
            'favorita' => (bool) $receita->favorita,
            'miniatura' => $receita->foto_miniatura ? Storage::disk('public')->url($receita->foto_miniatura) : null,
            'tipos' => $this->tiposDe($receita),
        ];
    }

    /** Os tipos na ordem escolhida; o primeiro é o principal. */
    private function tiposDe(Receita $receita): array
    {
        return $receita->tipos->map(fn (Tipo $tipo) => ['slug' => $tipo->slug, 'nome' => $tipo->nome])->all();
    }
}
