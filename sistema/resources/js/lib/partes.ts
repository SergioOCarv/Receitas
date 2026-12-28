// As partes da receita ("Creme", "Cobertura") viram subtítulo (C-122). No texto salvo, cada ingrediente
// leva a sua: "[Creme] 3 gemas". A mesma regra está no App\Support\PartesDosIngredientes.

export interface GrupoDeIngredientes {
    /** Nulo: ingredientes sem parte, que vêm sempre primeiro. */
    nome: string | null;
    itens: string[];
}

const PARTE = /^\[([^[\]]{1,60})\]\s*(\S.*)$/u;

export function agruparPorParte(ingredientes: string[]): GrupoDeIngredientes[] {
    const grupos = new Map<string, GrupoDeIngredientes>([['', { nome: null, itens: [] }]]);

    for (const texto of ingredientes) {
        const achado = PARTE.exec(texto);
        const nome = achado?.[1].trim() || null;
        const chave = nome?.toLowerCase() ?? '';
        if (!grupos.has(chave)) grupos.set(chave, { nome, itens: [] });
        grupos.get(chave)!.itens.push(achado?.[2] ?? texto);
    }

    return [...grupos.values()].filter((grupo) => grupo.itens.length);
}
