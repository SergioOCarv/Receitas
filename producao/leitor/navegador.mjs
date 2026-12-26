// Abre o post num Chromium sem tela, sem login e sem disfarce, e lê o que a própria página anuncia.
import { chromium } from 'playwright-core';
import { interpretar } from './instagram.mjs';

const LIMITE = 30_000;

// O navegador só acha estes nomes na rede. Vale também para redirecionamentos e para o que a página carrega.
const REDE = 'MAP * ~NOTFOUND, EXCLUDE instagram.com, EXCLUDE *.instagram.com, EXCLUDE *.cdninstagram.com, EXCLUDE *.fbcdn.net';

export async function abrirNavegador() {
    // A trava do próprio Chromium precisa do seccomp.json no contêiner; sem ele, o navegador nem abre.
    return chromium.launch({ chromiumSandbox: true, args: [`--host-resolver-rules=${REDE}`], timeout: LIMITE });
}

export async function lerInstagram(endereco) {
    const prazo = Date.now() + LIMITE;
    // Um navegador por leitura: nada fica guardado de uma para a outra, e a memória é devolvida.
    const navegador = await abrirNavegador();
    const matar = setTimeout(() => navegador.close().catch(() => {}), LIMITE + 5_000);

    try {
        const pagina = await navegador.newPage({ locale: 'pt-BR', serviceWorkers: 'block' });
        // Só o texto interessa: sem baixar fotos e vídeos, gasta menos memória.
        await pagina.route('**/*', (rota) => (['image', 'media', 'font'].includes(rota.request().resourceType()) ? rota.abort() : rota.continue()));
        await pagina.goto(endereco, { waitUntil: 'domcontentloaded', timeout: LIMITE });

        while (Date.now() < prazo) {
            // O link curto (/share/) troca de página no meio: a leitura que falhar é repetida.
            const resultado = interpretar(await lerMetas(pagina).catch(() => ({ endereco: pagina.url() })));
            if (resultado) return resultado;
            await pagina.waitForTimeout(500);
        }

        return { erro: 'tempo' };
    } catch (erro) {
        if (erro.name === 'TimeoutError') return { erro: 'tempo' };
        throw erro;
    } finally {
        clearTimeout(matar);
        await navegador.close().catch(() => {});
    }
}

function lerMetas(pagina) {
    return pagina.evaluate(() => {
        const meta = (nome) => document.querySelector(`meta[property="${nome}"]`)?.content;
        return { endereco: location.href, titulo: document.title, url: meta('og:url'), descricao: meta('og:description'), imagem: meta('og:image') };
    });
}
