// Service worker do Bom Bocado.
// Faz duas coisas: deixa o app instalável e recebe o que vem do menu Compartilhar do Android (passo 50).
// O cache das receitas para uso sem internet entra na Fase 10 (design 5.11).
// Fica em public/ (não em public/build/) para controlar todas as páginas do app.

// Os mesmos nomes de resources/js/lib/compartilhado.ts, que lê o que é guardado aqui.
const GUARDADO = 'bb-compartilhado';
const DADOS = '/bb-compartilhado/dados';
const FOTO = '/bb-compartilhado/foto-';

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

    // Só o Compartilhar. O resto o navegador busca na rede, como um site comum.
    if (method === 'POST' && new URL(url).pathname === COMPARTILHAR.pathname) {
        evento.respondWith(receber(evento.request));
    }
});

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
