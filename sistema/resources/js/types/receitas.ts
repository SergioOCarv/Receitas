// Formatos das receitas que o servidor manda para as telas.

export interface TipoDaReceita {
    slug: string;
    nome: string;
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
