<?php

namespace App\Http\Controllers;

use App\Acoes\RegistrarPedido;
use App\Consultas\ListaDeReceitas;
use App\Http\Requests\ImportacaoRequest;
use App\Jobs\LerPedido;
use App\Models\Livro;
use App\Models\Receita;
use App\Support\LivroDaPessoa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Receitas que chegam pelo Compartilhar do Android (passo 50) ou por foto tirada no app (56a). */
class ImportacaoController extends Controller
{
    /** A tela lê o que o sw.js guardou no celular e envia sozinha; depois, mostra o resultado. */
    public function create(Request $request): Response
    {
        return Inertia::render('importacao/Compartilhar', [
            'resultado' => $request->session()->get('resultado'),
            'confirmar' => $this->precisaConfirmar($request),
        ]);
    }

    /**
     * Outro site pode mandar um formulário para o endereço do Compartilhar, e o sw.js não tem como
     * saber. O navegador conta a origem neste cabeçalho: o Android chega como "none". Depois do login
     * a tela é aberta pelo próprio app (Inertia) e a origem se perdeu, então também confirma.
     */
    private function precisaConfirmar(Request $request): bool
    {
        return $request->hasHeader('X-Inertia')
            || ! in_array($request->header('Sec-Fetch-Site'), ['none', 'same-origin'], true);
    }

    /** "Fotografar receita" no "+" (passo 56a). O livro já vem escolhido, como na receita nova (P54). */
    public function fotografar(Request $request, ListaDeReceitas $lista): Response
    {
        $livros = $lista->livros($request->user());

        return Inertia::render('importacao/Fotografar', [
            'livros' => $livros,
            'livroInicial' => LivroDaPessoa::doEndereco($request, $livros) ?? $request->user()->livroDeDestino()->id,
        ]);
    }

    public function store(ImportacaoRequest $request, RegistrarPedido $registrar): RedirectResponse
    {
        $doApp = $request->validated('livro_id');
        $livro = $doApp ? Livro::findOrFail($doApp) : $request->user()->livroDeDestino();
        $pedido = $registrar->executar(
            $request->user(),
            $livro,
            $request->validated('envio'),
            $request->linkLimpo(),
            $request->file('fotos') ?? [],
        );

        // Do "Fotografar receita", volta para a lista, que mostra a leitura em andamento.
        if ($doApp) {
            return to_route('receitas.index')->with('status', 'Recebida! A receita aparece aqui assim que for lida.');
        }

        // No envio repetido, vale o livro do primeiro.
        $livro = $pedido?->livro ?? $livro;

        return to_route('importacoes.create')->with('resultado', [
            'situacao' => $pedido ? 'recebida' : 'repetida',
            'livro' => $livro->e_pessoal ? 'Meu livro' : $livro->nome,
        ]);
    }

    /** "Ler de novo" no rascunho (passo 57). A permissão está na rota. */
    public function lerDeNovo(Receita $receita): RedirectResponse
    {
        if ($receita->podeSerLidaDeNovo()) {
            LerPedido::reenviar($receita->pedido);
        }

        return to_route('receitas.show', $receita);
    }

    /**
     * Só chega aqui se o sw.js ainda não estiver ativo no celular. Não grava nada (este endereço
     * não tem a proteção CSRF): a tela pede para compartilhar de novo.
     */
    public function semServiceWorker(): RedirectResponse
    {
        return to_route('importacoes.create', status: 303);
    }
}
