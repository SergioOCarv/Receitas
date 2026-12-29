// Service worker do Bom Bocado.
// Deixa o app instalável, recebe o que vem do menu Compartilhar do Android (passo 50) e, sem internet,
// entrega as receitas guardadas no celular (passo 67). Quem guarda é o resources/js/lib/receitasGuardadas.ts.
// Fica em public/ (não em public/build/) para controlar todas as páginas do app.

// Os mesmos nomes de resources/js/lib/compartilhado.ts, que lê o que é guardado aqui.
const GUARDADO = 'bb-compartilhado';
const DADOS = '/bb-compartilhado/dados';
const FOTO = '/bb-compartilhado/foto-';

// Os mesmos nomes de resources/js/lib/receitasGuardadas.ts.
const DO_APP = 'bb-app';
const DAS_RECEITAS = 'bb-receitas';

const endereco = (caminho) => new URL(caminho, self.registration.scope);
const COMPARTILHAR = new URL('./compartilhar', self.registration.scope);

self.addEventListener('install', () => {
    // Uma versão nova assume logo, sem esperar fechar o app.
    self.skipWaiting();
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (evento) => {
    const { method, url } = evento.request;

    if (method === 'POST' && new URL(url).pathname === COMPARTILHAR.pathname) {
        evento.respondWith(receber(evento.request));
        return;
    }

    // Daqui em diante, só leitura e só do app. O resto o navegador busca na rede, como um site comum.
    if (method !== 'GET' || !url.startsWith(self.registration.scope)) return;

    const { pathname } = new URL(url);
    if (pathname.startsWith(endereco('./build/assets/').pathname)) evento.respondWith(arquivoDoApp(evento.request));
    else if (pathname.startsWith(endereco('./storage/').pathname)) evento.respondWith(foto(evento.request));
    else if (evento.request.mode === 'navigate' || evento.request.headers.get('X-Inertia')) evento.respondWith(tela(evento.request));
});

/** O nome do arquivo muda com o conteúdo: o guardado nunca fica velho. */
async function arquivoDoApp(pedido) {
    return (await (await caches.open(DO_APP)).match(pedido, { ignoreVary: true })) ?? fetch(pedido);
}

async function foto(pedido) {
    try {
        return await fetch(pedido);
    } catch (erro) {
        const guardada = await (await caches.open(DAS_RECEITAS)).match(pedido, { ignoreVary: true });
        if (guardada) return guardada;
        throw erro;
    }
}

/** Com internet, a do servidor. Sem ela, ou com o servidor fora do ar, a guardada, se houver. */
async function tela(pedido) {
    let resposta;
    let erro;
    try {
        resposta = await fetch(pedido);
    } catch (falha) {
        erro = falha;
    }

    const id = numeroDaReceita(pedido.url);
    if (resposta && ![502, 503, 504].includes(resposta.status)) {
        // Apagada, ou de um livro de que a pessoa saiu: a cópia também não fica.
        if (id && [403, 404].includes(resposta.status)) await (await caches.open(DAS_RECEITAS)).delete(endereco(`./bb-receitas/${id}`).href);
        return resposta;
    }

    const guardada = await telaGuardada(pedido, id).catch(() => null);
    if (guardada) return guardada;
    if (resposta) return resposta;
    throw erro;
}

function numeroDaReceita(url) {
    const { pathname } = new URL(url);
    const pasta = endereco('./receitas/').pathname;
    const resto = pathname.startsWith(pasta) ? pathname.slice(pasta.length) : '';
    return /^\d+$/.test(resto) ? resto : null;
}

async function telaGuardada(pedido, id) {
    const doApp = Boolean(pedido.headers.get('X-Inertia'));
    // Pedaço de tela (o "Ver mais", as perguntas de tempos em tempos): não há o que entregar.
    if (doApp && pedido.headers.get('X-Inertia-Partial-Data')) return null;

    const { pathname } = new URL(pedido.url);
    let pagina = null;
    if (id) pagina = await receitaGuardada(endereco(`./bb-receitas/${id}`).href);
    else if ([endereco('./').pathname, endereco('./receitas').pathname].includes(pathname)) pagina = await listaDasGuardadas();

    if (doApp) return pagina && new Response(JSON.stringify(pagina), { headers: { 'Content-Type': 'application/json', 'X-Inertia': 'true', Vary: 'X-Inertia' } });

    const base = await (await caches.open(DO_APP)).match(endereco('./sem-conexao').href, { ignoreVary: true });
    if (!base) return null;
    let html = await base.text();
    if (pagina) html = html.replace(/data-page="[^"]*"/, () => `data-page="${protegido(JSON.stringify(pagina))}"`);
    return new Response(html, { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

function protegido(texto) {
    return texto.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#039;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

async function receitaGuardada(chave) {
    const resposta = await (await caches.open(DAS_RECEITAS)).match(chave);
    if (!resposta) return null;
    const pagina = await resposta.json();
    return { ...pagina, props: { ...pagina.props, semConexao: true } };
}

/** A tela da lista só com as receitas que abrem sem internet, a mais nova primeiro. */
async function listaDasGuardadas() {
    const cache = await caches.open(DAS_RECEITAS);
    const pasta = endereco('./bb-receitas/').href;
    const chaves = (await cache.keys()).map(({ url }) => url).filter((url) => url.startsWith(pasta) && /^\d+$/.test(url.slice(pasta.length)));
    const paginas = (await Promise.all(chaves.map(receitaGuardada))).filter(Boolean).sort((a, b) => b.props.receita.id - a.props.receita.id);
    if (!paginas.length) return null;

    const { props, version } = paginas[0];
    return {
        component: 'receitas/Lista',
        url: endereco('./receitas').pathname,
        version,
        clearHistory: false,
        encryptHistory: false,
        props: {
            errors: {},
            name: props.name,
            auth: props.auth,
            receitas: paginas.map(({ props: { receita } }) => ({
                id: receita.id,
                titulo: receita.titulo,
                rascunho: receita.rascunho,
                favorita: receita.favorita,
                miniatura: receita.foto,
                letraCursiva: receita.letraCursiva ?? false,
                tipos: receita.tipos,
            })),
            proxima: null,
            filtros: { busca: '', tipo: '', favoritas: false, rascunhos: false, cursiva: false, livro: null },
            livros: [],
            chips: { tipos: [], rascunhos: 0, cursiva: false },
            avisos: [],
            lendo: 0,
            status: null,
            desfazer: null,
            semConexao: true,
        },
    };
}

/**
 * Guarda no celular o que foi compartilhado e abre a tela, que envia ao servidor. Assim o envio
 * tem a proteção do app e não se perde se a pessoa precisar entrar antes.
 */
async function receber(pedido) {
    try {
        const formulario = await pedido.formData();
        const fotos = formulario.getAll('fotos').filter((foto) => foto instanceof File && foto.size > 0);
        const texto = (campo) => String(formulario.get(campo) ?? '');

        await caches.delete(GUARDADO);
        const cache = await caches.open(GUARDADO);
        await Promise.all(fotos.map((foto, i) => cache.put(FOTO + i, new Response(foto))));
        // Por último: sem este item, a tela considera que não há nada guardado.
        await cache.put(
            DADOS,
            Response.json({
                envio: self.crypto.randomUUID(),
                quando: Date.now(),
                titulo: texto('titulo'),
                texto: texto('texto'),
                link: texto('link'),
                fotos: fotos.map((foto) => foto.name),
            }),
        );
    } catch (erro) {
        console.error('Não deu para guardar o que foi compartilhado', erro);
        await caches.delete(GUARDADO).catch(() => {});
    }

    return Response.redirect(COMPARTILHAR.href, 303);
}
