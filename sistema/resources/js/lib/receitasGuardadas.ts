// As receitas abertas ficam no celular, com a foto, para abrir sem internet (passo 67).
// Aqui se guarda e se apaga; quem entrega é o public/sw.js, que usa os mesmos nomes.
import type { Page } from '@inertiajs/core';

const DO_APP = 'bb-app';
const DAS_RECEITAS = 'bb-receitas';
const MAXIMO = 200;
const QUANDO = 'X-Guardada-Em';
const VERSAO = 'X-Versao';
/** Entre uma conferência e outra do que a pessoa ainda pode ver. */
const INTERVALO = 60_000;

const temCache = () => 'caches' in window && 'serviceWorker' in navigator;
/** Raiz do app: "/" na produção, "/receitas/" no Docker de testes. */
const endereco = (caminho: string) => new URL(caminho, route('sem-conexao')).href;
const chaveDa = (id: number | string) => endereco(`bb-receitas/${id}`);
const chaveDoDono = () => endereco('bb-receitas/dono');

// Uma coisa de cada vez: apagar tudo ao trocar de pessoa não pode cruzar com o que está sendo guardado.
let fila: Promise<unknown> = Promise.resolve();
function emFila(tarefa: () => Promise<unknown>) {
    if (!temCache()) return;
    // Sem espaço ou sem internet, o app segue normal: só não há cópia.
    fila = fila.then(tarefa).catch((erro) => console.warn('Receitas guardadas:', erro));
}

const usuarioDe = (pagina: Page) => (pagina.props.auth as { user: { id: number } | null } | undefined)?.user?.id ?? null;

let conferidaEm = 0;
export function aoAbrirTela(pagina: Page) {
    if (pagina.props.semConexao || pagina.component === 'SemConexao') return;

    const usuario = usuarioDe(pagina);
    emFila(() => conferirDono(usuario));
    if (!usuario) return;

    emFila(() => guardarApp(pagina.version));
    // Depois de apagar ou tirar do livro, a lista chega com um aviso: confere na hora.
    if (pagina.component === 'receitas/Lista' && (pagina.props.status || Date.now() - conferidaEm > INTERVALO)) {
        conferidaEm = Date.now();
        emFila(tirarAsQueNaoVeMais);
    }
}

export function guardarReceita({ component, props, url, version }: Pick<Page, 'component' | 'props' | 'url' | 'version'>) {
    if (props.semConexao) return;
    // Cópia sem os vigias do Vue e sem o que só vale agora: aviso e fotos das páginas, que não ficam no celular.
    const pagina = JSON.parse(JSON.stringify({ component, props: { ...props, status: null, paginas: [] }, url, version, clearHistory: false, encryptHistory: false }));
    const { id, foto } = pagina.props.receita as { id: number; foto: string | null };

    emFila(async () => {
        await conferirDono(usuarioDe(pagina));
        const cache = await caches.open(DAS_RECEITAS);
        const antiga = await fotoDa(cache, chaveDa(id));
        if (antiga && antiga !== foto) await cache.delete(antiga);

        await cache.put(chaveDa(id), Response.json(pagina, { headers: { [QUANDO]: String(Date.now()) } }));
        if (foto && !(await cache.match(foto))) await cache.add(foto);
        await tirarAsMaisAntigas(cache);
    });
}

/** Sem ninguém na conta, ou com outra pessoa, as cópias somem. */
async function conferirDono(usuario: number | null) {
    const cache = await caches.open(DAS_RECEITAS);
    const dono = await (await cache.match(chaveDoDono()))?.json();
    if (dono === usuario && usuario !== null) return;

    await caches.delete(DAS_RECEITAS);
    if (usuario !== null) await (await caches.open(DAS_RECEITAS)).put(chaveDoDono(), Response.json(usuario));
}

async function fotoDa(cache: Cache, chave: string): Promise<string | null> {
    return (await (await cache.match(chave))?.json())?.props.receita.foto ?? null;
}

async function tirar(cache: Cache, chave: string) {
    const foto = await fotoDa(cache, chave);
    if (foto) await cache.delete(foto);
    await cache.delete(chave);
}

async function guardadas(cache: Cache): Promise<{ id: string; chave: string }[]> {
    const pasta = endereco('bb-receitas/');
    return (await cache.keys())
        .map(({ url }) => ({ id: url.startsWith(pasta) ? url.slice(pasta.length) : '', chave: url }))
        .filter(({ id }) => /^\d+$/.test(id));
}

async function tirarAsMaisAntigas(cache: Cache) {
    const todas = await guardadas(cache);
    if (todas.length <= MAXIMO) return;

    const comData = await Promise.all(todas.map(async ({ chave }) => ({ chave, quando: Number((await cache.match(chave))?.headers.get(QUANDO)) })));
    comData.sort((a, b) => b.quando - a.quando);
    for (const { chave } of comData.slice(MAXIMO)) await tirar(cache, chave);
}

/** Apagadas, ou de um livro de que a pessoa saiu. */
async function tirarAsQueNaoVeMais() {
    const cache = await caches.open(DAS_RECEITAS);
    const todas = await guardadas(cache);
    if (!todas.length) return;

    const resposta = await fetch(`${endereco('receitas/guardadas')}?ids=${todas.map(({ id }) => id).join(',')}`, { headers: { Accept: 'application/json' } });
    if (!resposta.ok) return;
    const { ids } = (await resposta.json()) as { ids: number[] };
    for (const { id, chave } of todas) if (!ids.includes(Number(id))) await tirar(cache, chave);
}

/** Telas, letras e a página base. Só baixa quando sai versão nova, e só o que mudou. */
async function guardarApp(versao: string | null) {
    const cache = await caches.open(DO_APP);
    const base = endereco('sem-conexao');
    if (!versao || (await cache.match(base))?.headers.get(VERSAO) === versao) return;

    const manifesto = await fetch(endereco('build/manifest.json'), { cache: 'no-cache' });
    // Sem os cookies: a página base não leva dado de ninguém.
    const pagina = await fetch(base, { credentials: 'omit', cache: 'no-store' });
    if (!manifesto.ok || !pagina.ok) return;

    const itens = Object.values((await manifesto.json()) as Record<string, { file: string; css?: string[]; assets?: string[] }>);
    const arquivos = new Set(itens.flatMap(({ file, css = [], assets = [] }) => [file, ...css, ...assets]).map((arquivo) => endereco(`build/${arquivo}`)));
    const jaTem = new Set((await cache.keys()).map(({ url }) => url));
    await cache.addAll([...arquivos].filter((arquivo) => !jaTem.has(arquivo)));

    // Por último: a versão só vale com todos os arquivos guardados.
    await cache.put(base, new Response(await pagina.text(), { headers: { 'Content-Type': 'text/html; charset=utf-8', [VERSAO]: versao } }));
    for (const url of jaTem) if (url !== base && !arquivos.has(url)) await cache.delete(url);
}
