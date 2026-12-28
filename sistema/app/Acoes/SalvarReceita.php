<?php

namespace App\Acoes;

use App\Models\Receita;
use App\Support\PartesDosIngredientes;
use App\Support\TextoDeBusca;
use Illuminate\Support\Facades\DB;

/**
 * Grava os campos de uma receita, nova ou já existente (passos 32 e 34). Ingredientes
 * e passos chegam como texto, um por linha, e são trocados por inteiro (não somados).
 * Livro, autor e situação não passam por aqui: quem chama grava antes.
 */
class SalvarReceita
{
    /**
     * @param  array{titulo: string, descricao?: ?string, porcoes?: ?string, tempo?: ?string,
     *     ingredientes?: ?string, passos?: ?string, tipos?: list<string>, link_origem?: ?string}  $dados
     */
    public function executar(Receita $receita, array $dados): Receita
    {
        return DB::transaction(function () use ($receita, $dados) {
            $receita->fill([
                'titulo' => $dados['titulo'],
                'descricao' => $dados['descricao'] ?? null,
                'porcoes' => $dados['porcoes'] ?? null,
                'tempo' => $dados['tempo'] ?? null,
                'link_origem' => $dados['link_origem'] ?? null,
            ])->save();

            $receita->ingredientes()->delete();
            foreach (PartesDosIngredientes::doFormulario($dados['ingredientes'] ?? null) as $ordem => $texto) {
                $receita->ingredientes()->create([
                    'ordem' => $ordem,
                    'texto' => $texto,
                    'nome_busca' => mb_substr(TextoDeBusca::normalizar($texto), 0, 300), // "ß" vira "ss" e passaria da coluna
                ]);
            }

            $receita->passos()->delete();
            foreach (self::linhas($dados['passos'] ?? null) as $ordem => $texto) {
                $receita->passos()->create(['ordem' => $ordem, 'texto' => $texto]);
            }

            $receita->definirTipos($dados['tipos'] ?? []);

            return $receita;
        });
    }

    /**
     * Uma linha por item, sem as vazias. Tira o marcador que a pessoa digitou no começo
     * ("- ", "• ", "1. ", "2) "), porque a tela já mostra os seus.
     *
     * @return list<string>
     */
    public static function linhas(?string $texto): array
    {
        $linhas = preg_split('/\R/u', (string) $texto);
        $limpas = array_map(
            fn (string $linha) => trim(preg_replace('/^\s*(?:[-•*]|\d{1,3}[.)])\s+/u', '', $linha)),
            $linhas,
        );

        return array_values(array_filter($limpas, fn (string $linha) => $linha !== ''));
    }
}
