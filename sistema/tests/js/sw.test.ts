import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { beforeEach, test } from 'node:test';
import vm from 'node:vm';

const BASE = 'https://app.test/receitas/'; // com subcaminho, como no Docker de testes
const codigo = readFileSync(new URL('../../public/sw.js', import.meta.url), 'utf8');

class CacheDeMentira {
    itens = new Map<string, Response>();
    chave = (pedido: string | { url: string }) => new URL(typeof pedido === 'string' ? pedido : pedido.url, BASE).href;
    match = async (pedido: string | { url: string }) => this.itens.get(this.chave(pedido))?.clone();
    put = async (pedido: string | { url: string }, resposta: Response) => void this.itens.set(this.chave(pedido), resposta);
    delete = async (pedido: string | { url: string }) => this.itens.delete(this.chave(pedido));
    keys = async () => [...this.itens.keys()].map((url) => ({ url }));
}

let guardados: Map<string, CacheDeMentira>;
let rede: () => Promise<Response>;
let aoBuscar: (evento: unknown) => void;
const semRede = () => Promise.reject(new TypeError('Failed to fetch'));

beforeEach(() => {
    guardados = new Map();
    const caches = {
        open: async (nome: string) => guardados.get(nome) ?? guardados.set(nome, new CacheDeMentira()).get(nome),
        delete: async (nome: string) => guardados.delete(nome),
    };
    const self = { registration: { scope: BASE }, location: new URL(`${BASE}sw.js`), addEventListener: (nome: string, f: typeof aoBuscar) => nome === 'fetch' && (aoBuscar = f) };
    vm.runInNewContext(codigo, { self, caches, fetch: () => rede(), URL, Response, console, Date, JSON });
    rede = semRede;
});

/** Nulo: o sw.js não se mete, e o navegador busca sozinho. */
async function pedir(caminho: string, { inertia = false, mode = 'navigate', ...cabecalhos }: Record<string, unknown> = {}, method = 'GET'): Promise<Response | null> {
    let resposta: Promise<Response> | null = null;
    const headers = new Headers({ ...(inertia ? { 'X-Inertia': 'true' } : {}), ...(cabecalhos as Record<string, string>) });
    aoBuscar({ request: { method, url: new URL(caminho, BASE).href, headers, mode: inertia ? 'cors' : mode }, respondWith: (r: Promise<Response>) => (resposta = r) });
    return resposta;
}

async function guardar(id: number, titulo: string, foto: string | null = null) {
    const { open } = { open: async (n: string) => guardados.get(n) ?? guardados.set(n, new CacheDeMentira()).get(n)! };
    const pagina = { component: 'receitas/Receita', url: `/receitas/receitas/${id}`, version: 'v1', props: { auth: { user: { id: 7, name: 'Ana' } }, receita: { id, titulo, foto, favorita: false, rascunho: false, tipos: [] } } };
    await (await open('bb-receitas')).put(`${BASE}bb-receitas/${id}`, Response.json(pagina));
    await (await open('bb-app')).put(`${BASE}sem-conexao`, new Response('<html><div id="app" data-page="{&quot;component&quot;:&quot;SemConexao&quot;}"></div></html>'));
}
const daPagina = async (resposta: Response) => JSON.parse(/data-page="([^"]*)"/.exec(await resposta.text())![1].replaceAll('&quot;', '"').replaceAll('&lt;', '<').replaceAll('&gt;', '>').replaceAll('&#039;', "'").replaceAll('&amp;', '&'));

test('com internet, a resposta é a do servidor', async () => {
    await guardar(1, 'Bolo');
    rede = async () => new Response('do servidor');
    assert.equal(await (await pedir('receitas/1'))!.text(), 'do servidor');
});

test('sem internet, a receita guardada abre pelo app e pelo endereço', async () => {
    await guardar(1, `Bolo "da vó" <b>&amp; $& 'x'`);
    const json = (await pedir('receitas/1', { inertia: true }))!;
    assert.equal(json.headers.get('X-Inertia'), 'true');
    const pagina = await json.json();
    assert.equal(pagina.props.semConexao, true);
    assert.deepEqual(await daPagina((await pedir('receitas/1'))!), pagina);
});

test('sem internet, a lista traz só as guardadas, a mais nova primeiro', async () => {
    await guardar(3, 'Bolo', '/storage/bolo.jpg');
    await guardar(12, 'Pudim');
    for (const caminho of ['./', 'receitas', 'receitas?busca=x']) {
        const pagina = await daPagina((await pedir(caminho))!);
        assert.equal(pagina.component, 'receitas/Lista');
        assert.equal(pagina.url, '/receitas/receitas');
        assert.deepEqual(pagina.props.receitas.map((r: { titulo: string; miniatura: string }) => [r.titulo, r.miniatura]), [['Pudim', null], ['Bolo', '/storage/bolo.jpg']]);
        assert.equal(pagina.props.auth.user.name, 'Ana');
    }
});

test('servidor fora do ar vale como sem internet', async () => {
    await guardar(1, 'Bolo');
    rede = async () => new Response('Bad Gateway', { status: 502 });
    assert.equal((await daPagina((await pedir('receitas/1'))!)).props.receita.titulo, 'Bolo');
    assert.equal((await pedir('conta', { inertia: true }))!.status, 502, 'sem cópia, segue a resposta do servidor');
});

test('o que não está guardado: a página avisa, e o pedido do app falha', async () => {
    await guardar(1, 'Bolo');
    assert.equal((await daPagina((await pedir('receitas/2'))!)).component, 'SemConexao');
    await assert.rejects(async () => pedir('receitas/2', { inertia: true }));
    await assert.rejects(async () => pedir('receitas', { inertia: true, 'X-Inertia-Partial-Data': 'lendo' }), 'recarga parcial não vira lista');
});

test('receita que o servidor nega sai do celular', async () => {
    await guardar(1, 'Bolo');
    rede = async () => new Response('', { status: 404 });
    assert.equal((await pedir('receitas/1'))!.status, 404);
    assert.equal((await guardados.get('bb-receitas')!.keys()).length, 0);
});

test('só mexe no que precisa', async () => {
    assert.equal(await pedir('receitas/1', {}, 'PUT'), null);
    assert.equal(await pedir('https://outro.example/x.js'), null);
    assert.equal(await pedir('receitas/guardadas?ids=1', { mode: 'cors' }), null);
});

test('arquivo do app guardado nem vai à rede; foto só usa a cópia sem internet', async () => {
    await guardar(1, 'Bolo');
    await guardados.get('bb-app')!.put(`${BASE}build/assets/app-1.js`, new Response('guardado'));
    await guardados.get('bb-receitas')!.put(`${BASE}storage/bolo.jpg`, new Response('foto guardada'));
    assert.equal(await (await pedir('build/assets/app-1.js', { mode: 'cors' }))!.text(), 'guardado');
    assert.equal(await (await pedir('storage/bolo.jpg', { mode: 'no-cors' }))!.text(), 'foto guardada');
    rede = async () => new Response('da rede');
    assert.equal(await (await pedir('storage/bolo.jpg', { mode: 'no-cors' }))!.text(), 'da rede');
    assert.equal(await (await pedir('build/assets/novo.js', { mode: 'cors' }))!.text(), 'da rede');
});
