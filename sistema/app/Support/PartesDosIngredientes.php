<?php

namespace App\Support;

use App\Acoes\SalvarReceita;

/**
 * As partes da receita ("Creme", "Cobertura") nos ingredientes (C-122). No banco e na resposta da IA,
 * cada item leva a sua: "[Creme] 3 gemas". No formulário, a parte é uma linha terminada em dois-pontos,
 * com os itens embaixo. Nas telas, quem agrupa é o resources/js/lib/partes.ts, com a mesma regra.
 */
final class PartesDosIngredientes
{
    private const NO_ITEM = '/^\[([^\[\]]{1,60})\]\s*(\S.*)$/u';

    private const NO_FORMULARIO = '/^\[?([^\[\]]{1,60}?)\]?\s*:$/u';

    /**
     * Os itens como vão para o banco: os sem parte primeiro, e cada parte junta, na ordem em que apareceu.
     * Parte sem nenhum item some.
     *
     * @return list<string>
     */
    public static function doFormulario(?string $texto): array
    {
        $itens = [];
        $parte = null;

        foreach (SalvarReceita::linhas($texto) as $linha) {
            if (preg_match(self::NO_FORMULARIO, $linha, $achado)) {
                // "Ingredientes:" é o nome da lista toda, não de uma parte.
                $parte = mb_strtolower($achado[1]) === 'ingredientes' ? null : $achado[1];
            } else {
                $itens[] = preg_match(self::NO_ITEM, $linha) || $parte === null ? $linha : "[{$parte}] {$linha}";
            }
        }

        $juntos = [];
        foreach (self::agrupar($itens) as ['nome' => $nome, 'itens' => $doGrupo]) {
            foreach ($doGrupo as $item) {
                $juntos[] = $nome === null ? $item : "[{$nome}] {$item}";
            }
        }

        return $juntos;
    }

    /** @param  iterable<string>  $textos  como estão no banco */
    public static function paraFormulario(iterable $textos): string
    {
        return implode("\n\n", array_map(
            fn (array $grupo) => ($grupo['nome'] === null ? '' : "{$grupo['nome']}:\n").implode("\n", $grupo['itens']),
            self::agrupar($textos),
        ));
    }

    /**
     * @param  iterable<string>  $textos
     * @return list<array{nome: ?string, itens: list<string>}>
     */
    private static function agrupar(iterable $textos): array
    {
        $grupos = ['' => ['nome' => null, 'itens' => []]];

        foreach ($textos as $texto) {
            [$nome, $item] = preg_match(self::NO_ITEM, $texto, $achado) ? [trim($achado[1]), $achado[2]] : [null, $texto];
            $chave = mb_strtolower((string) $nome);
            $grupos[$chave] ??= ['nome' => $nome, 'itens' => []];
            $grupos[$chave]['itens'][] = $item;
        }

        return array_values(array_filter($grupos, fn (array $grupo) => $grupo['itens'] !== []));
    }
}
