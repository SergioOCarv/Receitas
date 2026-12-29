<?php

namespace App\Acoes;

use App\Models\FotoOriginal;
use App\Models\PaginaDoPedido;
use App\Models\Receita;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * As fotos da receita em letra cursiva (C-125). São arquivos próprios da receita, e não do envio:
 * assim seguem com ela na cópia, na lixeira e quando o autor exclui a conta.
 */
class GuardarFotosOriginais
{
    /** Dentro de "paginas", que o backup já leva. */
    private const PASTA = 'paginas/originais';

    /** Deixa as fotos de acordo com a marca. Chamar dentro da transação que salva, antes do apagarPaginasSemUso. */
    public function acompanhar(Receita $receita): void
    {
        if (! $receita->letra_cursiva) {
            $this->apagar($receita);

            return;
        }
        if ($receita->situacao !== Receita::PRONTA) {
            return; // o rascunho ainda usa as fotos do envio
        }

        Receita::whereKey($receita->id)->lockForUpdate()->first(); // toque duplo
        if ($receita->fotosOriginais()->lockForUpdate()->doesntExist()) {
            $this->gravar($receita, $receita->pedido?->paginas()->get()->filter->pronta()->map(fn (PaginaDoPedido $pagina) => $pagina->arquivo) ?? collect());
        }
    }

    /** A foto de um rascunho é só de quem o edita: a cópia não a leva. */
    public function copiar(Receita $de, Receita $para): void
    {
        if ($de->situacao === Receita::PRONTA) {
            $this->gravar($para, $de->fotosOriginais()->pluck('arquivo'));
        }
    }

    private function apagar(Receita $receita): void
    {
        $arquivos = $receita->fotosOriginais()->pluck('arquivo')->all();
        $receita->fotosOriginais()->delete();
        // Só depois de o banco confirmar: arquivo apagado não volta.
        DB::afterCommit(fn () => Storage::disk('local')->delete($arquivos));
    }

    /** @param  Collection<int, string>  $arquivos */
    private function gravar(Receita $receita, Collection $arquivos): void
    {
        $disco = Storage::disk('local');
        $criados = [];
        try {
            // Um arquivo que já não existe não pode impedir a pessoa de salvar.
            foreach ($arquivos->filter(fn (string $arquivo) => $disco->exists($arquivo))->values() as $ordem => $arquivo) {
                $criados[] = $novo = self::PASTA."/{$receita->id}-".Str::random(20).'.jpg';
                if (! $disco->copy($arquivo, $novo)) {
                    throw ValidationException::withMessages(['letra_cursiva' => 'Não consegui guardar a foto original. Tente de novo.']);
                }
                (new FotoOriginal)->forceFill(['receita_id' => $receita->id, 'arquivo' => $novo, 'ordem' => $ordem])->save();
            }
        } catch (Throwable $erro) {
            // O banco se desfaz sozinho; os arquivos, não.
            $disco->delete($criados);

            throw $erro;
        }
    }
}
