<?php

namespace App\Http\Controllers;

use App\Acoes\RemoverMembro;
use App\Models\Livro;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Quem está no livro (passo 45). A permissão de cada ação está na rota. */
class MembroController extends Controller
{
    private const MAXIMO_DE_MEMBROS = 20;

    /** O dono adiciona pelo e-mail alguém que já tem conta. */
    public function store(Request $request, Livro $livro): RedirectResponse
    {
        $dados = $request->validate(
            ['email' => ['required', 'string', 'email', 'max:255']],
            ['email.*' => 'Informe um e-mail válido.'],
        );

        // Os e-mails são gravados em minúsculas (CriarConta).
        $pessoa = User::where('email', Str::lower($dados['email']))->first();

        // A conta bloqueada recebe a mesma resposta de quem não tem conta: o dono não fica sabendo.
        $erro = match (true) {
            $pessoa === null || $pessoa->estaBloqueado() => 'Não há conta com esse e-mail. Só quem já usa o Bom Bocado entra num livro.',
            $livro->temMembro($pessoa) => 'Essa pessoa já está no livro.',
            $livro->membros()->count() >= self::MAXIMO_DE_MEMBROS => 'O livro já tem '.self::MAXIMO_DE_MEMBROS.' membros.',
            default => null,
        };
        if ($erro) {
            throw ValidationException::withMessages(['email' => $erro]);
        }

        // Dois toques seguidos não dão erro: quem já entrou fica como está.
        $livro->membros()->syncWithoutDetaching([$pessoa->id]);

        return to_route('livros.show', $livro)->with('status', "{$pessoa->name} entrou no livro.");
    }

    /** O membro é procurado dentro do livro: qualquer outra pessoa dá 404. */
    public function destroy(Livro $livro, int $membro, RemoverMembro $remover): RedirectResponse
    {
        $pessoa = $livro->membros()->findOrFail($membro);
        $remover->executar($livro, $pessoa);

        return to_route('livros.show', $livro)->with('status', "{$pessoa->name} saiu do livro.");
    }

    public function confirmarSair(Request $request, Livro $livro): Response
    {
        return Inertia::render('livros/Sair', [
            'livro' => ['id' => $livro->id, 'nome' => $livro->nome],
            'minhas' => $livro->receitas()->where('autor_id', $request->user()->id)->count(),
        ]);
    }

    public function sair(Request $request, Livro $livro, RemoverMembro $remover): RedirectResponse
    {
        $remover->executar($livro, $request->user());

        return to_route('livros.index')->with('status', "Você saiu do livro {$livro->nome}.");
    }
}
