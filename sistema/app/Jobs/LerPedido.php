<?php

namespace App\Jobs;

use App\Acoes\CriarReceitaDoPedido;
use App\Acoes\PrepararPagina;
use App\Acoes\SalvarFotoReceita;
use App\Consultas\LinkNoLivro;
use App\Ia\ExtratorClaude;
use App\Ia\ExtratorDeReceita;
use App\Ia\ReceitaExtraida;
use App\Ia\SemReceita;
use App\Leitura\BuscadorSeguro;
use App\Leitura\FalhaDeLeitura;
use App\Leitura\Leitor;
use App\Leitura\LeitorComFala;
use App\Leitura\Leitores;
use App\Leitura\TextoLido;
use App\Models\PaginaDoPedido;
use App\Models\PedidoDeImportacao;
use App\Models\User;
use App\Support\LinkCompartilhado;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lê um pedido do Compartilhar e cria a receita (passo 56). O que falha vira rascunho com o motivo.
 * Um erro inesperado deixa o pedido em "lendo": o bombocado:retomar-importacoes tenta de novo.
 */
class LerPedido implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Provisório: o limite ajustável vem no passo 61. */
    private const LEITURAS_POR_DIA = 30;

    /** Segundos em que o mesmo pedido não entra de novo na fila. */
    public int $uniqueFor = 600;

    public function __construct(public int $pedido)
    {
        $this->onQueue('importacao');
    }

    public function uniqueId(): string
    {
        return (string) $this->pedido;
    }

    public static function enviar(PedidoDeImportacao $pedido): void
    {
        self::dispatch($pedido->id);
    }

    /** "Ler de novo" no rascunho (P60). Dois toques fazem uma leitura: só um consegue mudar a situação. */
    public static function reenviar(PedidoDeImportacao $pedido): void
    {
        $mudou = PedidoDeImportacao::whereKey($pedido->id)->where('situacao', PedidoDeImportacao::RASCUNHO)
            ->update(['situacao' => PedidoDeImportacao::RECEBIDO, 'tentativas' => 0]);

        if ($mudou === 1) {
            self::enviar($pedido);
        }
    }

    public function handle(Leitores $leitores, ExtratorDeReceita $extrator, CriarReceitaDoPedido $criar): void
    {
        $pedido = PedidoDeImportacao::find($this->pedido);

        // A conta bloqueada espera: se voltar, o pedido é lido.
        if (! $pedido || $pedido->usuario->estaBloqueado() || ! $this->comecar($pedido)) {
            return;
        }

        Context::addHidden(ExtratorClaude::USUARIO, $pedido->user_id);
        $lido = null;
        try {
            $this->gastarLeitura($pedido->usuario);

            if ($pedido->origem === PedidoDeImportacao::FOTO) {
                $paginas = $pedido->paginas->map(fn (PaginaDoPedido $pagina) => app(PrepararPagina::class)->executar($pagina));
                $criar->dasFotos($pedido, $extrator->dasPaginas($paginas->all()));

                return;
            }

            $leitor = $leitores->para($pedido->link);
            $lido = $leitor->ler($pedido->link);
            $pedido->forceFill(['texto_lido' => $lido->texto])->save();

            // O link curto só mostra de que post é depois de lido.
            if (LinkNoLivro::existe($pedido->destino(), $lido->endereco, $pedido)) {
                if ($pedido->receita()->exists()) {
                    throw new FalhaDeLeitura('Esta receita já está no livro.');
                }
                $pedido->forceFill(['situacao' => PedidoDeImportacao::REPETIDO])->save();

                return;
            }
            $pedido->forceFill(['link' => $lido->endereco, 'link_chave' => LinkCompartilhado::chave($lido->endereco)])->save();

            $criar->pronta($pedido, $this->extrair($pedido, $leitor, $extrator, $lido), $this->capa($lido));
        } catch (FalhaDeLeitura $falha) {
            $criar->rascunho($pedido, $falha->getMessage(), $this->capa($lido));
        }
    }

    /** No vídeo, a receita costuma estar na descrição; a fala só é pedida quando falta receita ou preparo. */
    private function extrair(PedidoDeImportacao $pedido, Leitor $leitor, ExtratorDeReceita $extrator, TextoLido $lido): ReceitaExtraida
    {
        $receita = null;
        try {
            $receita = $extrator->doTexto($lido->texto);
        } catch (SemReceita $falha) {
            if (! $leitor instanceof LeitorComFala) {
                throw $falha;
            }
        }

        if (! $leitor instanceof LeitorComFala || $receita?->passos) {
            return $receita;
        }

        try {
            $comFala = $leitor->comFala($lido);
            $pedido->forceFill(['texto_lido' => $comFala->texto])->save();

            return $extrator->doTexto($comFala->texto);
        } catch (FalhaDeLeitura $falha) {
            // Os ingredientes da descrição valem mais que um rascunho vazio.
            return $receita ?? throw $falha;
        }
    }

    /** Uma leitura por pedido, mesmo que o trabalho rode duas vezes: só um consegue mudar a situação. */
    private function comecar(PedidoDeImportacao $pedido): bool
    {
        $mudou = PedidoDeImportacao::whereKey($pedido->id)->where('situacao', PedidoDeImportacao::RECEBIDO)
            ->increment('tentativas', 1, ['situacao' => PedidoDeImportacao::LENDO]);
        $pedido->refresh();

        return $mudou === 1;
    }

    private function gastarLeitura(User $usuario): void
    {
        $chave = "leituras|{$usuario->id}|".now('America/Sao_Paulo')->toDateString();

        if (! RateLimiter::attempt($chave, self::LEITURAS_POR_DIA, fn () => true, 86_400)) {
            throw new FalhaDeLeitura('Você já usou as '.self::LEITURAS_POR_DIA.' leituras de hoje. Tente de novo amanhã.');
        }
    }

    /** @return ?array{foto: string, miniatura: string} nulo se não houver foto ou se ela falhar: a receita entra sem capa */
    private function capa(?TextoLido $lido): ?array
    {
        if (! $lido?->foto) {
            return null;
        }

        $arquivo = tempnam(sys_get_temp_dir(), 'capa');
        try {
            file_put_contents($arquivo, app(BuscadorSeguro::class)->imagem($lido->foto)->corpo);

            return app(SalvarFotoReceita::class)->preparar(new UploadedFile($arquivo, 'capa', test: true));
        } catch (FalhaDeLeitura|ValidationException) {
            return null;
        } catch (Throwable $erro) {
            report($erro);

            return null;
        } finally {
            unlink($arquivo);
        }
    }
}
