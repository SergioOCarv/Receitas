<?php

namespace App\Http\Controllers;

use App\Acoes\RegistrarPedido;
use App\Http\Requests\ImportacaoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Receitas que chegam pelo Compartilhar do Android (passo 50). */
class ImportacaoController extends Controller
{
    /** A tela lê o que o sw.js guardou no celular e envia sozinha; depois, mostra o resultado. */
    public function create(Request $request): Response
    {
        return Inertia::render('importacao/Compartilhar', [
            'resultado' => $request->session()->get('resultado'),
        ]);
    }

    public function store(ImportacaoRequest $request, RegistrarPedido $registrar): RedirectResponse
    {
        $livro = $request->user()->livroDeDestino();
        $pedido = $registrar->executar(
            $request->user(),
            $livro,
            $request->validated('envio'),
            $request->linkLimpo(),
            $request->file('fotos') ?? [],
        );
        // No envio repetido, vale o livro do primeiro.
        $livro = $pedido?->livro ?? $livro;

        return to_route('importacoes.create')->with('resultado', [
            'situacao' => $pedido ? 'recebida' : 'repetida',
            'livro' => $livro->e_pessoal ? 'Meu livro' : $livro->nome,
        ]);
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
