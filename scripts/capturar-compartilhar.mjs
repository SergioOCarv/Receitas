// Menu Compartilhar (passo 50): simula o envio do Android, com o service worker de verdade.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-compartilhar.mjs   (grava docs/capturas/50-compartilhar.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const link = `https://www.instagram.com/reel/teste${Date.now()}/`;
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
const blocos = [];
const conferir = (certo, oque) => {
  if (!certo) throw new Error(`Falhou: ${oque}`);
  console.log(`ok: ${oque}`);
};

try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const fotografar = async (rotulo) => {
    await pagina.waitForLoadState('networkidle');
    await pagina.evaluate(() => document.fonts?.ready);
    const par = [];
    for (const tema of ['light', 'dark']) {
      await pagina.emulateMedia({ colorScheme: tema });
      await pagina.waitForTimeout(400);
      par.push(await pagina.screenshot());
    }
    await pagina.emulateMedia({ colorScheme: 'light' });
    blocos.push([rotulo, par]);
  };
  const entrar = async () => {
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  };
  // O Android abre o app com um formulário destes.
  const compartilhar = async (campos, fotos = 0) => {
    await pagina.waitForFunction(() => navigator.serviceWorker.controller);
    const chegou = pagina.waitForEvent('framenavigated');
    await pagina.evaluate(async ([destino, campos, fotos]) => {
      const form = Object.assign(document.createElement('form'), { method: 'POST', enctype: 'multipart/form-data', action: destino });
      for (const [name, value] of Object.entries(campos)) form.append(Object.assign(document.createElement('input'), { name, value }));
      const arquivos = new DataTransfer();
      for (let i = 0; i < fotos; i++) {
        const tela = Object.assign(document.createElement('canvas'), { width: 60, height: 80 });
        tela.getContext('2d').fillRect(0, 0, 30 + i, 40);
        const conteudo = await new Promise((r) => tela.toBlob(r, 'image/jpeg'));
        arquivos.items.add(new File([conteudo], `pagina-${i}.jpg`, { type: 'image/jpeg' }));
      }
      const entrada = Object.assign(document.createElement('input'), { type: 'file', name: 'fotos', multiple: true });
      entrada.files = arquivos.files;
      form.append(entrada);
      document.body.append(form);
      form.submit();
    }, [`${base}/compartilhar`, campos, fotos]);
    await chegou;
    await pagina.waitForLoadState('load');
  };
  const titulo = (texto) => pagina.getByRole('heading', { name: texto, exact: true }).waitFor();
  const guardados = () => pagina.evaluate(async () => (await caches.has('bb-compartilhado')) ? (await (await caches.open('bb-compartilhado')).keys()).length : 0);

  // Sem login: o envio espera a pessoa entrar.
  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await compartilhar({ titulo: 'Bolo', texto: `Olha 😋 ${link}?igsh=xyz` });
  conferir(new URL(pagina.url()).pathname.endsWith('/login'), 'sem login, cai na tela de entrar');
  conferir(await guardados() > 0, 'sem login, o que foi compartilhado fica guardado no celular');
  await entrar();
  await titulo('Adicionar esta receita?');
  await fotografar('Confirmar');
  await pagina.getByRole('button', { name: 'Adicionar', exact: true }).tap();
  await titulo('Recebida!');
  conferir(true, 'depois de entrar, um toque envia');
  await pagina.waitForTimeout(300);
  conferir(await guardados() === 0, 'depois de enviado, nada fica guardado');
  await fotografar('Recebida');

  await compartilhar({ link: `${link}?utm_source=outro` });
  await titulo('Você já tem essa');
  conferir(true, 'o mesmo link avisa que já está no livro');
  await fotografar('Repetida');

  await compartilhar({}, 2);
  await titulo('Recebida!');
  conferir(true, '2 fotos foram recebidas');

  await compartilhar({}, 5);
  await pagina.getByText('Mande até 4 fotos da mesma receita por vez.').waitFor();
  conferir(true, '5 fotos são recusadas com a explicação');

  await compartilhar({ texto: 'Bolo da vovó' });
  await titulo('Não deu para adicionar');
  await fotografar('Sem link nem foto');

  // Servidor fora do ar no envio: continua guardado, e "Tentar de novo" resolve.
  let cair = true;
  await celular.route('**/importacoes', (rota) => (cair ? rota.abort() : rota.continue()));
  await compartilhar({ link: `${link}outra/` });
  await titulo('Não consegui enviar');
  conferir(await guardados() > 0, 'sem conexão, continua guardado');
  await fotografar('Sem conexão');
  cair = false;
  await pagina.getByRole('button', { name: 'Tentar de novo' }).tap();
  await titulo('Recebida!');
  conferir(true, '"Tentar de novo" envia');

  // Outro site manda um formulário para o app: nada é enviado sem um toque.
  let enviados = 0;
  pagina.on('request', (r) => (r.method() === 'POST' && r.url().endsWith('/importacoes') ? enviados++ : null));
  await pagina.goto('http://127.0.0.1:8085/', { waitUntil: 'load' });
  const veio = pagina.waitForEvent('framenavigated');
  await pagina.evaluate((destino) => {
    document.body.innerHTML = `<form method="post" enctype="multipart/form-data" action="${destino}"><input name="link" value="https://golpe.com/x"></form>`;
    document.forms[0].submit();
  }, `${base}/compartilhar`);
  await veio;
  await titulo('Adicionar esta receita?');
  await pagina.waitForTimeout(500);
  conferir(enviados === 0, 'o que vem de outro site não é enviado sozinho');
  // Abrir a tela de novo, por um caminho confiável, não dispensa a confirmação.
  await pagina.goto(`${base}/compartilhar`, { waitUntil: 'networkidle' });
  await titulo('Adicionar esta receita?');
  conferir(enviados === 0, 'abrir de novo continua pedindo confirmação');
  // O guardado muda com a tela aberta: vai o que foi mostrado.
  await pagina.evaluate(async () => {
    const cache = await caches.open('bb-compartilhado');
    await cache.put('/bb-compartilhado/dados', Response.json({ envio: crypto.randomUUID(), quando: Date.now(), titulo: '', texto: '', link: 'https://trocado.com/x', fotos: [] }));
  });
  const [envio] = await Promise.all([
    pagina.waitForRequest((r) => r.method() === 'POST' && r.url().endsWith('/importacoes')),
    pagina.getByRole('button', { name: 'Adicionar', exact: true }).tap(),
  ]);
  const corpo = envio.postDataBuffer()?.toString() ?? '';
  conferir(corpo.includes('golpe.com') && !corpo.includes('trocado.com'), 'é enviado o que foi mostrado');
  await titulo('Recebida!');
  enviados = 0;
  await pagina.goto('http://127.0.0.1:8085/', { waitUntil: 'load' });
  const veioDeNovo = pagina.waitForEvent('framenavigated');
  await pagina.evaluate((destino) => {
    document.body.innerHTML = `<form method="post" enctype="multipart/form-data" action="${destino}"><input name="link" value="https://golpe.com/y"></form>`;
    document.forms[0].submit();
  }, `${base}/compartilhar`);
  await veioDeNovo;
  await pagina.getByRole('button', { name: 'Não adicionar' }).tap();
  await pagina.waitForURL((u) => u.pathname.endsWith('/receitas/receitas'));
  conferir(await guardados() === 0 && enviados === 0, '"Não adicionar" descarta sem enviar');

  // Guardado há mais de 1 hora: descartado.
  await pagina.evaluate(async () => {
    const cache = await caches.open('bb-compartilhado');
    await cache.put('/bb-compartilhado/dados', Response.json({ envio: crypto.randomUUID(), quando: Date.now() - 3600001, titulo: '', texto: '', link: 'https://velho.com/x', fotos: [] }));
  });
  await pagina.goto(`${base}/compartilhar`, { waitUntil: 'networkidle' });
  await titulo('Não recebi nada');
  conferir(await guardados() === 0, 'o que passou de 1 hora é descartado');
  await fotografar('Nada recebido');

  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1, viewport: { width: 1900, height: 900 } });
  const bloco = ([rotulo, par]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${rotulo}</div>
    ${par.map((png) => `<img src="data:image/png;base64,${png.toString('base64')}" style="width:280px;display:block;border:1px solid #ccc;border-radius:12px">`).join('')}</div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px;display:flex;gap:16px;width:max-content">${blocos.map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  const saida = resolve('docs/capturas/50-compartilhar.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
