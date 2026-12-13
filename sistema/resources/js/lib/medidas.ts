// "Colher" e "xícara" viram ícone na lista de ingredientes. Vale só na tela: o texto salvo
// continua com a palavra, então a edição e a busca não mudam. A palavra só é trocada quando
// vem depois de uma quantidade ("colher de pau" fica como está).

export type Medida = { medida: 'colher' | 'xicara'; palavra: string };

const QUANTIDADE = String.raw`(?:\d+(?:[.,/]\d+)?|\d*\s?[½⅓¼¾⅔⅛]|uma?|duas|dois|tr[eê]s|quatro|cinco|seis|meia|meio)`;
const MEDIDA = new RegExp(String.raw`(?<=(?<![\p{L}])${QUANTIDADE}\s*)(?:colher(?:es|s)?|x[ií]caras?)(?!\p{L})`, 'giu');

/** O texto em pedaços: trechos comuns e as medidas que viram ícone. */
export function separarMedidas(texto: string): (string | Medida)[] {
    const partes: (string | Medida)[] = [];
    let fim = 0;

    for (const achado of texto.matchAll(MEDIDA)) {
        const palavra = achado[0];
        partes.push(texto.slice(fim, achado.index), { medida: palavra.toLowerCase().startsWith('c') ? 'colher' : 'xicara', palavra });
        fim = achado.index + palavra.length;
    }
    partes.push(texto.slice(fim));

    return partes.filter((parte) => parte !== '');
}
