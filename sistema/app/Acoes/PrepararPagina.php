<?php

namespace App\Acoes;

use App\Leitura\FalhaDeLeitura;
use App\Models\PaginaDoPedido;
use App\Support\LeitorDeImagem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Deixa a foto de uma página pronta para a IA e para a tela de conferência (passo 55a): em pé, com até
 * 2000 px, em JPEG e sem os dados escondidos. Troca a original no disco, uma vez só.
 */
class PrepararPagina
{
    private const LADO = 2000;

    public function __construct(private LeitorDeImagem $leitor) {}

    /**
     * @return string o JPEG
     *
     * @throws FalhaDeLeitura
     */
    public function executar(PaginaDoPedido $pagina): string
    {
        $disco = Storage::disk('local');
        $original = $pagina->arquivo;
        if (! $disco->exists($original)) {
            throw new FalhaDeLeitura('A foto deste envio não está mais guardada. Mande de novo.');
        }
        if ($pagina->pronta()) {
            return $disco->get($original);
        }

        $jpeg = $this->jpeg($disco->path($original));
        $nova = dirname($original).'/'.Str::random(40).PaginaDoPedido::PRONTA;
        $disco->put($nova, $jpeg);

        // Se a conta foi excluída enquanto isso, a página não existe mais: a foto nova não pode sobrar.
        $trocou = PaginaDoPedido::whereKey($pagina->id)->update(['arquivo' => $nova]);
        $disco->delete($trocou ? $original : $nova);

        return $jpeg;
    }

    /** @throws FalhaDeLeitura */
    public function jpeg(string $caminho): string
    {
        try {
            return (string) $this->leitor->abrir($caminho)->scaleDown(self::LADO, self::LADO)->toJpeg(85);
        } catch (ValidationException $erro) {
            throw new FalhaDeLeitura($erro->getMessage());
        }
    }
}
