// Formatos das receitas que o servidor manda para as telas.

export interface TipoDaReceita {
    slug: string;
    nome: string;
}

/** A receita inteira (ReceitaController::show). */
export interface ReceitaCompleta {
    id: number;
    titulo: string;
    descricao: string | null;
    porcoes: string | null;
    tempo: string | null;
    foto: string | null;
    linkOrigem: string | null;
    livro: string;
    autor: string | null;
    favorita: boolean;
    rascunho: boolean;
    tipos: TipoDaReceita[];
    ingredientes: string[];
    passos: string[];
}

/** Uma linha da lista (ReceitaController::itemDaLista). */
export interface ItemDaLista {
    id: number;
    titulo: string;
    rascunho: boolean;
    favorita: boolean;
    miniatura: string | null;
    tipos: TipoDaReceita[];
}
