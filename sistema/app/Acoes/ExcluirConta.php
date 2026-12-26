<?php

namespace App\Acoes;

use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\Livro;
use App\Models\PaginaDoPedido;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Exclui a conta de vez (passo 48a, design 5.14). O que é só da pessoa some; as receitas dela
 * nos livros dos outros ficam sem autor. A ordem importa: os livros compartilhados mudam de
 * dono, ou são desfeitos, antes de o livro pessoal ser apagado.
 */
class ExcluirConta
{
    public function __construct(
        private ApagarLivro $apagarLivro,
        private EncerrarOutrasSessoes $encerrar,
    ) {}

    public function executar(User $usuario): void
    {
        [$arquivos, $paginas] = DB::transaction(function () use ($usuario) {
            // Trava os administradores: dois saindo ao mesmo tempo não deixam o app sem nenhum.
            User::where('e_admin', true)->lockForUpdate()->get();
            abort_if($usuario->eUnicoAdmin(), 403);

            $usuario->livros()->where('e_pessoal', false)->get()->each($this->passarAdiante(...));

            $pessoais = $usuario->livros()->where('e_pessoal', true)->pluck('id');
            $arquivos = [
                ...$this->apagarReceitas(Receita::onlyTrashed()->where('autor_id', $usuario->id)),
                ...$this->apagarReceitas(Receita::withTrashed()->whereIn('livro_id', $pessoais)),
                $usuario->foto,
            ];
            Livro::whereKey($pessoais)->delete();

            $pedidos = PedidoDeImportacao::where('user_id', $usuario->id)->pluck('id');
            $paginas = PaginaDoPedido::whereIn('pedido_id', $pedidos)->pluck('arquivo')->all();
            PedidoDeImportacao::whereKey($pedidos)->delete();

            $this->tirarDosConvites($usuario);
            Indicacao::where('indicado_por_id', $usuario->id)->orWhere('email', $usuario->email)->delete();
            DB::table('password_reset_tokens')->where('email', $usuario->email)->delete();
            $this->encerrar->executar($usuario);

            // O banco faz o resto: receitas nos livros dos outros ficam com autor nulo;
            // favoritos e participações somem.
            User::whereKey($usuario->id)->delete();

            return [$arquivos, $paginas];
        });

        // Só depois de o banco confirmar: arquivo apagado não volta.
        Storage::disk('public')->delete(array_filter($arquivos));
        Storage::disk('local')->delete($paginas);
    }

    /** O membro mais antigo vira o dono; sem membros, o livro acaba. */
    private function passarAdiante(Livro $livro): void
    {
        $herdeiro = $livro->membros()->first();

        if (! $herdeiro) {
            $this->apagarLivro->executar($livro);

            return;
        }

        $livro->membros()->detach($herdeiro);
        $livro->forceFill(['dono_id' => $herdeiro->id])->save();
    }

    /** @return list<?string> as fotos, para apagar do disco no fim */
    private function apagarReceitas(Builder $consulta): array
    {
        $receitas = $consulta->get();
        $receitas->each->forceDelete();

        return [...$receitas->pluck('foto'), ...$receitas->pluck('foto_miniatura')];
    }

    /** O convite que ela aceitou guarda nome e e-mail; os que ela enviou passam a outro administrador. */
    private function tirarDosConvites(User $usuario): void
    {
        Convite::where('email', $usuario->email)->delete();

        if ($outro = User::administradoresAtivos()->whereKeyNot($usuario->id)->oldest('id')->first()) {
            Convite::where('convidado_por_id', $usuario->id)->update(['convidado_por_id' => $outro->id]);
        }
    }
}
