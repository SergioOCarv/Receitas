// A receita como imagem 9:16, desenhada no próprio celular (passo 64). Nada vai para o servidor.
// Onde vai cada texto: paginasDaImagem.ts.
import icone from '../../icone/bom-bocado.svg?raw';
import { ALTURA, ICONE_DO_RODAPE, LARGURA, montarPaginas, type Fonte, type Pagina, type ReceitaNaImagem } from './paginasDaImagem';
import { CORES_DA_IMAGEM } from './tipos';

export interface ReceitaParaImagem extends ReceitaNaImagem {
    foto: string | null;
    tipos: { slug: string }[];
}

const LARANJA = '#ff6b2c';
const AZUL_DO_ICONE = '#4fb3ff';
const CURVA = 193;
/** O SVG do ícone não diz o tamanho, e sem ele alguns navegadores não o desenham. */
const ICONE = `data:image/svg+xml,${encodeURIComponent(icone.replace('<svg ', '<svg width="240" height="240" '))}`;

const css = (fonte: Fonte) => `${fonte.peso} ${fonte.tamanho}px ${fonte.familia === 'titulo' ? 'Unbounded' : '"DM Sans"'}, sans-serif`;

function novaTela(largura: number, altura: number) {
    const tela = document.createElement('canvas');
    tela.width = largura;
    tela.height = altura;
    // Sem o willReadFrequently, alguns navegadores devolvem a imagem vazia.
    return { tela, desenho: tela.getContext('2d', { willReadFrequently: true })! };
}

/** As fontes vêm em pedaços por letra: pede os que a receita usa. Sem elas, sai com a letra do celular. */
async function carregarFontes(texto: string) {
    const fontes = ['700 48px Unbounded', '400 48px "DM Sans"', '700 48px "DM Sans"'];
    await Promise.allSettled(fontes.map((fonte) => document.fonts.load(fonte, texto)));
}

/** Nulo se não abrir: no lugar da foto, a imagem sai com a rosquinha. */
async function abrirImagem(endereco: string | null): Promise<HTMLImageElement | null> {
    if (!endereco) return null;
    try {
        const foto = new Image();
        foto.crossOrigin = 'anonymous'; // de outro endereço, sem permissão, ela travaria o canvas
        foto.src = endereco;
        await foto.decode();
        return foto;
    } catch {
        return null;
    }
}

/** A mesma rosquinha do CapaSemFoto.vue, num quadro de 100 x 100. */
function rosquinha(lado: number): HTMLCanvasElement {
    const { tela, desenho } = novaTela(lado, lado);
    const bola = (x: number, y: number, rx: number, ry = rx) => {
        desenho.beginPath();
        desenho.ellipse(x, y, rx, ry, 0, 0, Math.PI * 2);
        desenho.fill();
    };
    desenho.scale(lado / 100, lado / 100);
    desenho.translate(50, 50);
    desenho.rotate((-18 * Math.PI) / 180);
    desenho.translate(-50, -50);
    desenho.fillStyle = '#fff';
    bola(50, 54, 34, 29);
    bola(31, 72, 5);
    bola(46, 80, 4.5);
    bola(63, 76, 5);
    desenho.globalCompositeOperation = 'destination-out'; // as mordidas e o furo
    bola(80, 30, 11);
    bola(88, 46, 9);
    bola(70, 19, 9);
    bola(50, 50, 9, 7);
    return tela;
}

function desenharCapa(desenho: CanvasRenderingContext2D, altura: number, foto: HTMLImageElement | null, tipo?: string) {
    desenho.save();
    desenho.beginPath();
    desenho.moveTo(0, 0);
    desenho.lineTo(LARGURA, 0);
    desenho.lineTo(LARGURA, altura);
    desenho.lineTo(CURVA, altura);
    desenho.arcTo(0, altura, 0, altura - CURVA, CURVA);
    desenho.closePath();
    desenho.clip();

    if (foto) {
        // Como o object-fit: cover: preenche o quadro e corta o que sobra, pelo meio.
        const escala = Math.max(LARGURA / foto.naturalWidth, altura / foto.naturalHeight);
        const [largura, alto] = [foto.naturalWidth * escala, foto.naturalHeight * escala];
        desenho.imageSmoothingQuality = 'high';
        desenho.drawImage(foto, (LARGURA - largura) / 2, (altura - alto) / 2, largura, alto);
    } else {
        desenho.fillStyle = (tipo && CORES_DA_IMAGEM[tipo]) || AZUL_DO_ICONE;
        desenho.fillRect(0, 0, LARGURA, altura);
        const lado = Math.round(Math.min(altura * 0.95, 670));
        desenho.drawImage(rosquinha(lado), (LARGURA - lado) / 2, (altura - lado) / 2);
    }
    desenho.restore();
}

function desenhar(pagina: Pagina, foto: HTMLImageElement | null, marca: HTMLImageElement | null, tipo?: string): Promise<Blob> {
    const { tela, desenho } = novaTela(LARGURA, ALTURA);
    desenho.fillStyle = LARANJA;
    desenho.fillRect(0, 0, LARGURA, ALTURA);
    if (pagina.foto) desenharCapa(desenho, pagina.foto, foto, tipo);
    if (marca) desenho.drawImage(marca, ICONE_DO_RODAPE.x, ICONE_DO_RODAPE.y, ICONE_DO_RODAPE.lado, ICONE_DO_RODAPE.lado);

    desenho.fillStyle = '#fff';
    for (const { texto, x, y, fonte } of pagina.textos) {
        desenho.font = css(fonte);
        desenho.fillText(texto, x, y);
    }

    return new Promise((pronto, falhou) =>
        tela.toBlob((blob) => (blob ? pronto(blob) : falhou(new Error('O celular não gerou a imagem.'))), 'image/jpeg', 0.92),
    );
}

/** "Pão de queijo" vira "pao-de-queijo". */
export function nomeDoArquivo(titulo: string): string {
    const nome = titulo.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
    return nome.replace(/[^a-z0-9]+/g, '-').slice(0, 60).replace(/^-|-$/g, '') || 'receita';
}

/** Uma imagem JPEG de 1080 x 1920, ou mais se a receita for longa. */
export async function gerarImagens(receita: ReceitaParaImagem): Promise<File[]> {
    const [foto, marca] = await Promise.all([
        abrirImagem(receita.foto),
        abrirImagem(ICONE),
        carregarFontes(['Bom Bocado Ingredientes Modo de preparo (continuação) 0123456789/…', receita.titulo, ...receita.ingredientes, ...receita.passos].join(' ')),
    ]);
    const { desenho } = novaTela(1, 1);
    const paginas = montarPaginas(receita, (texto, fonte) => {
        desenho.font = css(fonte);
        return desenho.measureText(texto).width;
    });

    const nome = nomeDoArquivo(receita.titulo);
    const arquivos: File[] = [];
    for (const [n, pagina] of paginas.entries()) {
        const parte = paginas.length > 1 ? `-${n + 1}` : '';
        arquivos.push(new File([await desenhar(pagina, foto, marca, receita.tipos[0]?.slug)], `${nome}${parte}.jpg`, { type: 'image/jpeg' }));
    }
    return arquivos;
}
