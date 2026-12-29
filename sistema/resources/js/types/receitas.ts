// Formatos das receitas que o servidor manda para as telas.

export interface TipoDaReceita {
    slug: string;
    nome: string;
}

/** A receita inteira (ReceitaController::show). */
/** A receita como o formulário de edição recebe: ingredientes e passos um por linha. */
export interface ReceitaNoFormulario {
    id: number;
    titulo: string;
    descricao: string | null;
    porcoes: string | null;
    tempo: string | null;
    linkOrigem: string | null;
    tipos: string[];
    ingredientes: string;
    passos: string;
    foto: string | null;
    /** Nulo: não há foto da página para guardar, e a opção não aparece (C-125). */
    letraCursiva: boolean | null;
}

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
    /** Por que a leitura não deu certo; nulo no rascunho escrito à mão. */
    motivo: string | null;
    /** O rascunho está sendo lido de novo. */
    lendo: boolean;
    /** Lida de uma foto e ainda não conferida: o que ficou em dúvida. */
    conferir: { titulo: boolean; trechos: string[] } | null;
    /** O link só trazia parte dos passos (C-123). */
    preparoIncompleto: boolean;
    /** Manuscrita, guardada com a foto (C-125). */
    letraCursiva: boolean;
    tipos: TipoDaReceita[];
    /** Os de uma parte vêm como "[Creme] 3 gemas"; quem agrupa é o lib/partes.ts. */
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
    letraCursiva: boolean;
    tipos: TipoDaReceita[];
}

/** O que os chips da lista marcam (passo 40). `tipo` vazio é nenhum. */
export interface FiltrosDeChip {
    tipo: string;
    favoritas: boolean;
    rascunhos: boolean;
    cursiva: boolean;
}

/** Um livro no seletor da lista (passo 41). O pessoal vem com o nome "Meu livro". */
export interface LivroDaLista {
    id: number;
    nome: string;
}
