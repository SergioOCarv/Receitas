// O que o sw.js guardou do menu Compartilhar do Android, à espera do envio (passo 50).
// Os nomes são os mesmos do public/sw.js.
const GUARDADO = 'bb-compartilhado';
const DADOS = '/bb-compartilhado/dados';
const FOTO = '/bb-compartilhado/foto-';

/** Tempo para a pessoa entrar no app, se precisar. Depois disso, o conteúdo é descartado. */
const VALIDADE = 60 * 60 * 1000;

export interface Compartilhado {
    envio: string;
    titulo: string;
    texto: string;
    link: string;
    fotos: File[];
    /** Já apareceu pedindo confirmação: só um toque o envia, mesmo que a tela seja aberta de novo. */
    confirmar: boolean;
}

export async function lerCompartilhado(): Promise<Compartilhado | null> {
    if (!('caches' in window)) return null;

    const cache = await caches.open(GUARDADO);
    const dados = await (await cache.match(DADOS))?.json();
    if (!dados || Date.now() - dados.quando > VALIDADE) {
        await esquecerCompartilhado();
        return null;
    }

    const fotos: File[] = [];
    for (const [i, nome] of (dados.fotos as string[]).entries()) {
        const conteudo = await (await cache.match(FOTO + i))?.blob();
        if (conteudo) fotos.push(new File([conteudo], nome || `foto-${i}`, { type: conteudo.type }));
    }

    return { envio: dados.envio, titulo: dados.titulo, texto: dados.texto, link: dados.link, fotos, confirmar: Boolean(dados.confirmar) };
}

export async function exigirConfirmacao(): Promise<void> {
    const cache = await caches.open(GUARDADO);
    const dados = await (await cache.match(DADOS))?.json();
    if (dados) await cache.put(DADOS, Response.json({ ...dados, confirmar: true }));
}

export async function esquecerCompartilhado(): Promise<void> {
    if ('caches' in window) await caches.delete(GUARDADO);
}
