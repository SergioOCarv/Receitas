// Onde vai cada texto na imagem da receita (passo 64, opção 3 de docs/prototipos/imagem-compartilhar.png).
// Só contas: quem desenha é o imagemDaReceita.ts. Medidas em pixels da imagem de 1080 x 1920.

import { agruparPorParte } from './partes.ts';

export const LARGURA = 1080;
export const ALTURA = 1920;

export interface Fonte {
    familia: 'titulo' | 'texto';
    peso: 400 | 700;
    tamanho: number;
}
/** Largura do texto, em pixels. */
export type Medir = (texto: string, fonte: Fonte) => number;
/** `y` é a linha de base. */
export interface TextoNaImagem {
    texto: string;
    x: number;
    y: number;
    fonte: Fonte;
}
export interface Pagina {
    /** Altura da foto; zero é sem foto. */
    foto: number;
    textos: TextoNaImagem[];
}
export interface ReceitaNaImagem {
    titulo: string;
    ingredientes: string[];
    passos: string[];
}
interface Item {
    texto: string;
    /** "Creme", "Cobertura": vira subtítulo. */
    parte: string | null;
}
interface Secao {
    titulo: string;
    itens: Item[];
    numerada: boolean;
}

const MARGEM = 64;
const UTIL = LARGURA - 2 * MARGEM;
/** O texto termina aqui; abaixo fica o rodapé. */
const FIM = ALTURA - 140;
/** O ícone do app no rodapé, antes do nome e centrado com ele. */
export const ICONE_DO_RODAPE = { x: MARGEM, y: ALTURA - 99, lado: 60 };
/** Primeiro a foto diminui, depois a letra. */
const FOTOS = [883, 780, 680, 576, 490, 422];
const LETRAS = [48, 46, 44, 42, 40, 38];
const TITULOS = [68, 60, 52];
const ENTRELINHA = 1.38;

const daLetra = (tamanho: number, peso: 400 | 700 = 400): Fonte => ({ familia: 'texto', peso, tamanho });
const doTitulo = (tamanho: number): Fonte => ({ familia: 'titulo', peso: 700, tamanho });

/** Quebra nos espaços; palavra maior que a linha é quebrada em qualquer letra. */
function quebrar(texto: string, largura: number, fonte: Fonte, medir: Medir): string[] {
    const cabe = (trecho: string) => medir(trecho, fonte) <= largura;
    const linhas: string[] = [];
    let linha = '';

    for (const palavra of texto.split(/[ \t\r\n]+/).filter(Boolean)) {
        if (linha && cabe(`${linha} ${palavra}`)) {
            linha += ` ${palavra}`;
            continue;
        }
        if (linha) linhas.push(linha);
        linha = palavra;
        if (cabe(palavra)) continue;

        linha = '';
        for (const letra of palavra) {
            if (linha && !cabe(linha + letra)) {
                linhas.push(linha);
                linha = '';
            }
            linha += letra;
        }
    }

    return linha ? [...linhas, linha] : linhas;
}

/** O título da primeira imagem, inteiro; nas outras, até duas linhas. */
function linhasDoTitulo(titulo: string, primeira: boolean, medir: Medir) {
    let fonte = doTitulo(TITULOS[0]);
    let linhas: string[] = [];
    for (const tamanho of TITULOS) {
        fonte = doTitulo(tamanho);
        linhas = quebrar(titulo, UTIL, fonte, medir);
        if (linhas.length <= (primeira ? 3 : 2)) return { fonte, linhas };
    }
    if (primeira) return { fonte, linhas };

    let segunda = linhas[1];
    while (segunda && medir(`${segunda}…`, fonte) > UTIL) segunda = Array.from(segunda).slice(0, -1).join('');
    return { fonte, linhas: [linhas[0], `${segunda.trimEnd()}…`] };
}

/** Põe as seções em quantas imagens precisar, com a letra e a foto dadas. Não parte um item, a não ser que ele não caiba numa imagem. */
function distribuir(titulo: string, secoes: Secao[], letra: number, foto: number, medir: Medir): Pagina[] {
    const paginas: Pagina[] = [];
    const altoDaLinha = letra * ENTRELINHA;
    const altoDaSecao = letra * 1.75;
    let y = 0; // alto da próxima linha
    let vazia = true;

    const escrever = (texto: string, x: number, fonte: Fonte, alto: number) => {
        paginas[paginas.length - 1].textos.push({ texto, x, y: Math.round(y + alto / 2 + fonte.tamanho * 0.35), fonte });
    };
    const abrir = () => {
        const primeira = paginas.length === 0;
        paginas.push({ foto: primeira ? foto : 0, textos: [] });
        y = primeira && foto ? foto + 40 : 84;
        const { fonte, linhas } = linhasDoTitulo(titulo, primeira, medir);
        for (const linha of linhas) {
            escrever(linha, MARGEM, fonte, fonte.tamanho * 1.1);
            y += fonte.tamanho * 1.1;
        }
        y += letra * 0.5;
        vazia = true;
    };
    const intitular = (texto: string) => {
        if (!vazia) y += letra * 0.45;
        // A Unbounded é larga: "Modo de preparo (continuação)" pode não caber na letra grande.
        const cabe = Math.min(1, UTIL / medir(texto, doTitulo(letra)));
        escrever(texto, MARGEM, doTitulo(Math.floor(letra * cabe)), altoDaSecao);
        y += altoDaSecao;
    };

    const subtitular = (parte: string) => {
        const cabe = Math.min(1, UTIL / medir(parte, daLetra(letra, 700)));
        escrever(parte, MARGEM, daLetra(Math.floor(letra * cabe), 700), altoDaLinha);
        y += altoDaLinha;
    };

    abrir();
    for (const { titulo: nome, itens, numerada } of secoes) {
        const recuo = numerada ? letra * 1.7 : 0;
        itens.forEach(({ texto, parte }, indice) => {
            const linhas = quebrar(texto, UTIL - recuo, daLetra(letra), medir);
            const alto = linhas.length * altoDaLinha;
            const parteNova = parte !== null && parte !== itens[indice - 1]?.parte;
            const respiro = parteNova && indice > 0 ? letra * 0.35 : 0;
            const cabecalho = (indice === 0 ? altoDaSecao + letra * 0.45 : 0) + (parteNova ? altoDaLinha + respiro : 0);

            if (!vazia && y + cabecalho + alto > FIM) {
                abrir();
                intitular(indice === 0 ? nome : `${nome} (continuação)`);
                if (parte) subtitular(parte);
            } else {
                if (indice === 0) intitular(nome);
                y += respiro;
                if (parte && parteNova) subtitular(parte);
            }

            linhas.forEach((linha, n) => {
                if (y + altoDaLinha > FIM) {
                    abrir();
                    intitular(`${nome} (continuação)`);
                }
                if (numerada && n === 0) escrever(String(indice + 1), MARGEM, daLetra(letra, 700), altoDaLinha);
                escrever(linha, MARGEM + recuo, daLetra(letra), altoDaLinha);
                y += altoDaLinha;
                vazia = false;
            });
            y += letra * (numerada ? 0.4 : 0.18);
        });
    }

    return paginas;
}

/** A maior letra que deixa tudo numa imagem só; nulo se não couber. */
function numaSo(titulo: string, secoes: Secao[], fotos: number[], medir: Medir): Pagina | null {
    for (const letra of LETRAS) {
        for (const foto of fotos) {
            const paginas = distribuir(titulo, secoes, letra, foto, medir);
            if (paginas.length === 1) return paginas[0];
        }
    }
    return null;
}

function escolher(titulo: string, secoes: Secao[], medir: Medir): Pagina[] {
    const unica = numaSo(titulo, secoes, FOTOS, medir);
    if (unica) return [unica];

    if (secoes.length === 2) {
        const ingredientes = numaSo(titulo, [secoes[0]], FOTOS, medir);
        const preparo = ingredientes && numaSo(titulo, [secoes[1]], [0], medir);
        if (ingredientes && preparo) return [ingredientes, preparo];
    }

    // O texto corre de uma para a outra: o menor número de imagens, com a maior letra que o mantém.
    const foto = FOTOS[FOTOS.length - 1];
    const menos = distribuir(titulo, secoes, LETRAS[LETRAS.length - 1], foto, medir);
    for (const letra of LETRAS) {
        const paginas = distribuir(titulo, secoes, letra, foto, medir);
        if (paginas.length <= menos.length) return paginas;
    }
    return menos;
}

export function montarPaginas(receita: ReceitaNaImagem, medir: Medir): Pagina[] {
    const ingredientes = agruparPorParte(receita.ingredientes).flatMap(({ nome, itens }) => itens.map((texto) => ({ texto, parte: nome })));
    const secoes = [
        { titulo: 'Ingredientes', itens: ingredientes, numerada: false },
        { titulo: 'Modo de preparo', itens: receita.passos.map((texto) => ({ texto, parte: null })), numerada: true },
    ].filter((secao) => secao.itens.length);
    const paginas = escolher(receita.titulo, secoes, medir);

    const rodape = doTitulo(32);
    paginas.forEach((pagina, n) => {
        pagina.textos.push({ texto: 'Bom Bocado', x: MARGEM + ICONE_DO_RODAPE.lado + 18, y: ALTURA - 58, fonte: rodape });
        if (paginas.length > 1) {
            const numero = `${n + 1}/${paginas.length}`;
            pagina.textos.push({ texto: numero, x: LARGURA - MARGEM - medir(numero, rodape), y: ALTURA - 58, fonte: rodape });
        }
    });

    return paginas;
}
