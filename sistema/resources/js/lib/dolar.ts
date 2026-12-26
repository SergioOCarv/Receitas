const formato = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Milionésimos de dólar (como o servidor guarda) em texto: "US$ 0,62". */
export const dolar = (microdolares: number) =>
    microdolares > 0 && microdolares < 5_000 ? 'menos de US$ 0,01' : `US$ ${formato.format(microdolares / 1_000_000)}`;
