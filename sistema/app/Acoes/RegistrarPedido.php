<?php

namespace App\Acoes;

use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\User;
use App\Support\LinkCompartilhado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Guarda o que chegou pelo Compartilhar (passo 50). Quem lê e cria a receita é a fila. */
class RegistrarPedido
{
    /**
     * @param  list<UploadedFile>  $fotos  usadas só quando não há link
     * @return ?PedidoDeImportacao nulo quando o link já está no livro
     */
    public function executar(User $usuario, Livro $livro, string $envio, ?string $link, array $fotos): ?PedidoDeImportacao
    {
        $gravados = [];

        try {
            return DB::transaction(function () use ($usuario, $livro, $envio, $link, $fotos, &$gravados) {
                // Um de cada vez por livro: dois envios juntos do mesmo link não passam os dois.
                Livro::whereKey($livro->id)->lockForUpdate()->first();

                if ($anterior = $this->pedidos($usuario)->where('envio', $envio)->first()) {
                    return $anterior;
                }

                $chave = LinkCompartilhado::chave($link);
                if ($chave && $this->jaEstaNoLivro($livro, $chave)) {
                    return null;
                }

                $pedido = $this->pedidos($usuario)->make([
                    'livro_id' => $livro->id,
                    'origem' => $link ? PedidoDeImportacao::LINK : PedidoDeImportacao::FOTO,
                    'link' => $link,
                    'link_chave' => $chave,
                    'envio' => $envio,
                ]);
                $pedido->forceFill(['user_id' => $usuario->id])->save();

                foreach ($link ? [] : array_values($fotos) as $ordem => $foto) {
                    $gravados[] = $arquivo = $foto->store(PedidoDeImportacao::PASTA."/{$pedido->id}", 'local');
                    $pedido->paginas()->create(['arquivo' => $arquivo, 'ordem' => $ordem]);
                }

                return $pedido;
            });
        } catch (Throwable $erro) {
            Storage::disk('local')->delete($gravados);
            throw $erro;
        }
    }

    private function pedidos(User $usuario)
    {
        return PedidoDeImportacao::where('user_id', $usuario->id);
    }

    /** Numa receita do livro (fora da lixeira) ou num pedido que ainda vai virar receita. */
    private function jaEstaNoLivro(Livro $livro, string $chave): bool
    {
        return PedidoDeImportacao::where(['livro_id' => $livro->id, 'link_chave' => $chave])
            ->whereIn('situacao', PedidoDeImportacao::EM_ANDAMENTO)
            ->exists()
            // O link da receita pode ter sido digitado à mão: compara já limpo.
            || $livro->receitas()->whereNotNull('link_origem')->pluck('link_origem')
                ->contains(fn (string $link) => LinkCompartilhado::chave($link) === $chave);
    }
}
