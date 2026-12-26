// Lista fixa de tipos de receita (design 5.6) e a cor de cada um (resources/css/tema.css).
// A ordem é a dos filtros na tela.

export interface Tipo {
    slug: string;
    nome: string;
}

export const TIPOS: Tipo[] = [
    { slug: 'quente', nome: 'Quente' },
    { slug: 'frio', nome: 'Frio' },
    { slug: 'gelado', nome: 'Gelado' },
    { slug: 'assado', nome: 'Assado' },
    { slug: 'frito', nome: 'Frito' },
    { slug: 'cozido', nome: 'Cozido' },
    { slug: 'cru-salada', nome: 'Cru/salada' },
    { slug: 'bebida', nome: 'Bebida' },
    { slug: 'doce', nome: 'Doce' },
    { slug: 'salgado', nome: 'Salgado' },
    { slug: 'sobremesa', nome: 'Sobremesa' },
    { slug: 'lanche', nome: 'Lanche' },
    { slug: 'cafe-da-manha', nome: 'Café da manhã' },
    { slug: 'prato-principal', nome: 'Prato principal' },
    { slug: 'acompanhamento', nome: 'Acompanhamento' },
    { slug: 'molho', nome: 'Molho' },
    { slug: 'pao-massa', nome: 'Pão/massa' },
    { slug: 'vegetariano', nome: 'Vegetariano' },
];

/** Cor do tipo como valor CSS (segue o tema claro/escuro). */
export function corDoTipo(slug: string): string {
    return `var(--tipo-${slug})`;
}

/** As cores do tema claro, para a imagem compartilhada, que é igual nos dois temas. Um teste as confere com o tema.css. */
export const CORES_DA_IMAGEM: Record<string, string> = {
    quente: '#ff6b2c',
    frio: '#2bb673',
    gelado: '#4fb3ff',
    assado: '#c8873a',
    frito: '#c98500',
    cozido: '#d9534f',
    'cru-salada': '#5f9e2f',
    bebida: '#9b6cff',
    doce: '#ff6fa5',
    salgado: '#6b7280',
    sobremesa: '#d6458c',
    lanche: '#e07b2a',
    'cafe-da-manha': '#8b5a2b',
    'prato-principal': '#121212',
    acompanhamento: '#7b8794',
    molho: '#b5362b',
    'pao-massa': '#b8864b',
    vegetariano: '#3d9140',
};
