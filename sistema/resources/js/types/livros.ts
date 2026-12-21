// Formatos dos livros que o servidor manda para as telas (LivroController).

/** O que a bolinha precisa. */
export interface PessoaDoLivro {
    id: number;
    nome: string;
    foto: string | null;
}

/** Uma linha de "Meus livros". `pessoas` traz só as primeiras; `donoNome` é nulo no que é meu. */
export interface LivroNaLista {
    id: number;
    nome: string;
    pessoal: boolean;
    receitas: number;
    quantasPessoas: number;
    pessoas: PessoaDoLivro[];
    donoNome: string | null;
}
