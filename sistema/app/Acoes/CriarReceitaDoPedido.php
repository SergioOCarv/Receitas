<?php

namespace App\Acoes;

use App\Ia\LeituraDePaginas;
use App\Ia\ReceitaExtraida;
use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use Illuminate\Support\Facades\DB;

/** Termina um pedido de importação: grava a receita, ou o rascunho com o motivo (passo 56). */
class CriarReceitaDoPedido
{
    public function __construct(private SalvarReceita $salvar, private SalvarFotoReceita $salvarFoto, private GuardarFotosOriginais $originais) {}

    /** @param  ?array{foto: string, miniatura: string}  $capa  do SalvarFotoReceita::preparar */
    public function pronta(PedidoDeImportacao $pedido, ReceitaExtraida $extraida, ?array $capa): void
    {
        $this->gravar($pedido, null, [$extraida], $capa);
    }

    /** Até 3 receitas por envio (P59). O que foi lido de uma página incompleta entra no rascunho. */
    public function dasFotos(PedidoDeImportacao $pedido, LeituraDePaginas $leitura): void
    {
        $this->gravar($pedido, $leitura->situacao === LeituraDePaginas::OK ? null : $leitura->explicacao, $leitura->receitas ?: [null],
            manuscrita: $leitura->manuscrita);
    }

    /** @param  ?array{foto: string, miniatura: string}  $capa */
    public function rascunho(PedidoDeImportacao $pedido, string $motivo, ?array $capa = null): void
    {
        $this->gravar($pedido, $motivo, [null], $capa);
    }

    /**
     * @param  ?string  $motivo  nulo quando a leitura deu certo; com ele, vira rascunho
     * @param  non-empty-list<?ReceitaExtraida>  $extraidas  nula = nada foi lido
     */
    private function gravar(PedidoDeImportacao $pedido, ?string $motivo, array $extraidas, ?array $capa = null, bool $manuscrita = false): void
    {
        $receita = DB::transaction(function () use ($pedido, $motivo, $extraidas, $manuscrita) {
            // A leitura demora: nesse tempo a pessoa pode ter excluído a conta ou saído do livro.
            $atual = PedidoDeImportacao::whereKey($pedido->id)->where('situacao', PedidoDeImportacao::LENDO)->lockForUpdate()->first();
            if (! $atual) {
                return null;
            }

            $rascunho = $atual->receita()->lockForUpdate()->first();
            if ($rascunho && ! $rascunho->esperaLeitura()) {
                // Lida de novo, mas a pessoa já completou ou apagou o rascunho: fica como ela deixou.
                $atual->forceFill(['situacao' => $rascunho->situacao === Receita::PRONTA ? PedidoDeImportacao::PRONTO : PedidoDeImportacao::RASCUNHO])->save();

                return null;
            }

            // A marca feita à mão no rascunho não sai com outra leitura.
            if ($manuscrita && $rascunho) {
                $rascunho->letra_cursiva = true;
            }

            // A primeira preenche o rascunho, se houver; as outras são sempre novas.
            $livro = $atual->destino();
            $primeira = $this->gravarUma($atual, $livro, $rascunho, $motivo, array_shift($extraidas), $manuscrita);
            foreach ($extraidas as $extraida) {
                $this->gravarUma($atual, $livro, null, $motivo, $extraida, $manuscrita);
            }

            $atual->forceFill(['situacao' => $motivo === null ? PedidoDeImportacao::PRONTO : PedidoDeImportacao::RASCUNHO, 'motivo' => $motivo])->save();

            return $primeira;
        });

        if ($receita && $capa && ! $receita->foto) {
            $this->salvarFoto->gravar($receita, $capa);
        }
    }

    private function gravarUma(PedidoDeImportacao $pedido, Livro $livro, ?Receita $rascunho, ?string $motivo, ?ReceitaExtraida $extraida, bool $manuscrita = false): Receita
    {
        $dados = $extraida?->dados() ?? ['titulo' => $pedido->nomeProvisorio()];
        if ($rascunho) {
            $dados = $this->semTrocar($rascunho, $pedido, $dados);
        }

        $receita = $rascunho ?? (new Receita)->forceFill([
            'livro_id' => $livro->id,
            'autor_id' => $pedido->user_id,
            'pedido_id' => $pedido->id,
            'letra_cursiva' => $manuscrita,
        ]);
        $receita->forceFill([
            'situacao' => $motivo === null ? Receita::PRONTA : Receita::RASCUNHO,
            'motivo_rascunho' => $motivo,
            'idioma_original' => $extraida?->idioma,
            'a_conferir' => $extraida && $pedido->origem === PedidoDeImportacao::FOTO,
            'duvidas' => $extraida?->duvidas(),
            'preparo_incompleto' => $extraida?->preparoIncompleto ?? false,
        ]);

        $this->salvar->executar($receita, [...$dados, 'link_origem' => $pedido->link]);
        if ($receita->letra_cursiva) {
            $this->originais->acompanhar($receita); // o "Conferi" apaga as do envio
        }

        return $receita;
    }

    /** O que a pessoa já escreveu no rascunho vale mais que a leitura. */
    private function semTrocar(Receita $rascunho, PedidoDeImportacao $pedido, array $dados): array
    {
        $escritos = array_filter($rascunho->only(['descricao', 'porcoes', 'tempo']));
        if ($rascunho->titulo !== $pedido->nomeProvisorio()) {
            $escritos['titulo'] = $rascunho->titulo;
        }
        if ($tipos = $rascunho->tipos()->pluck('slug')->all()) {
            $escritos['tipos'] = $tipos;
        }

        return [...$dados, ...$escritos];
    }
}
