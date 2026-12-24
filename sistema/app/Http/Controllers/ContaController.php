<?php

namespace App\Http\Controllers;

use App\Acoes\EncerrarOutrasSessoes;
use App\Acoes\SalvarFotoPerfil;
use App\Consultas\ListaDeReceitas;
use App\Support\LeitorDeImagem;
use App\Support\LimiteDeSenha;
use App\Support\LivroDaPessoa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Opções do usuário, abertas pela bolinha do topo (design 5.2). */
class ContaController extends Controller
{
    public function opcoes(Request $request, ListaDeReceitas $lista): Response
    {
        return Inertia::render('conta/Opcoes', [
            'status' => $request->session()->get('status'),
            'livros' => $lista->livros($request->user()),
            'livroPadrao' => $request->user()->livroDeDestino()?->id,
        ]);
    }

    /** Para onde vão as receitas novas e as que chegam pelo Compartilhar (passo 47). */
    public function atualizarLivroPadrao(Request $request): RedirectResponse
    {
        $dados = $request->validate(
            ['livro_id' => ['required', ...LivroDaPessoa::regras($request->user())]],
            LivroDaPessoa::mensagens('livro_id'),
        );

        $request->user()->forceFill(['livro_padrao_id' => (int) $dados['livro_id']])->save();

        return to_route('conta')->with('status', 'Livro padrão alterado.');
    }

    /** Só o nome (P45). O e-mail não muda por aqui: a conta nasce por convite. */
    public function atualizarNome(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        $request->user()->update($dados);

        return to_route('conta')->with('status', 'Nome salvo.');
    }

    public function salvarFoto(Request $request, SalvarFotoPerfil $salvar): RedirectResponse
    {
        $request->validate(
            ['foto' => ['required', ...LeitorDeImagem::regras()]],
            LeitorDeImagem::mensagens('foto'),
        );

        $salvar->executar($request->user(), $request->file('foto'));

        return to_route('conta')->with('status', 'Foto salva.');
    }

    public function senha(): Response
    {
        return Inertia::render('conta/Senha');
    }

    /** Troca a senha (passo 26): confere a atual, com limite de tentativas, e desconecta os outros aparelhos. */
    public function atualizarSenha(Request $request, EncerrarOutrasSessoes $encerrar): RedirectResponse
    {
        $usuario = $request->user();
        $chave = 'trocar-senha|'.$usuario->id;
        LimiteDeSenha::conferir($chave, 'current_password');

        if (! Hash::check((string) $request->input('current_password'), $usuario->password)) {
            LimiteDeSenha::errou($chave);

            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }

        $dados = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        LimiteDeSenha::acertou($chave);

        $usuario->forceFill(['password' => Hash::make($dados['password'])])->save();
        $encerrar->executar($usuario, $request->session()->getId());

        return to_route('conta')->with('status', 'Senha alterada.');
    }

    /** Volta para a bolinha com a inicial. */
    public function tirarFoto(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if ($anterior = $usuario->foto) {
            $usuario->forceFill(['foto' => null])->save();
            Storage::disk('public')->delete($anterior);
        }

        return to_route('conta')->with('status', 'Foto retirada.');
    }
}
