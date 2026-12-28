// Ingredientes por partes (C-122) e o aviso de preparo incompleto (C-123), claro e escuro.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar partes
// Uso:   node scripts/capturar-partes.mjs   (grava docs/capturas/122-partes.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const blocos = [];
const conferir = (certo, oque) => {
  if (!certo) throw new Error(`Falhou: ${oque}`);
  console.log(`ok: ${oque}`);
};
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const fotografar = async (rotulo) => {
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
  const abrir = async (titulo) => {
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await pagina.getByText(titulo).click();
    await pagina.getByRole('heading', { name: titulo }).waitFor();
  };
  const aoAlto = (alvo) => alvo.evaluate((e) => window.scrollTo(0, e.getBoundingClientRect().top + scrollY - 70));

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await abrir('Pavê de exemplo');
  conferir((await pagina.locator('h3').allTextContents()).map((t) => t.trim()).join() === 'Creme,Cobertura', 'as partes são subtítulos, na ordem');
  conferir(!(await pagina.locator('article').innerText()).includes('['), 'nenhum colchete na tela');
  await aoAlto(pagina.getByRole('heading', { name: 'Ingredientes' }));
  await fotografar('Ingredientes por partes');

  const editar = (await pagina.url()) + '/editar';
  await pagina.goto(editar, { waitUntil: 'networkidle' });
  conferir((await pagina.inputValue('#ingredientes')).includes('\n\nCreme:\n3 gemas'), 'o formulário mostra "Creme:" com os itens embaixo');
  await pagina.locator('#ingredientes').evaluate((e) => (e.rows = 14));
  await aoAlto(pagina.locator('label[for="ingredientes"]'));
  await fotografar('Editar');

  await abrir('Mousse de exemplo');
  const aviso = pagina.getByRole('heading', { name: 'O preparo parece incompleto' });
  conferir((await pagina.getByRole('link', { name: 'Ver original' }).getAttribute('href')) === 'https://www.instagram.com/reel/exemplo-mousse/', '"Ver original" leva ao post');
  await fotografar('Preparo incompleto');
  await pagina.getByRole('link', { name: 'Completar' }).tap();
  await pagina.waitForURL((u) => u.pathname.endsWith('/editar'));
  await pagina.fill('#passos', 'Bata tudo.\nCubra com a ganache.\nGele por 4 horas.');
  await pagina.getByRole('button', { name: /^Salvar/ }).last().tap();
  await pagina.getByText('Alterações salvas.').waitFor();
  conferir((await aviso.count()) === 0, 'salvar tira o aviso');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1800, height: 900 } });
  const img = (png) => `<img src="data:image/png;base64,${png.toString('base64')}" style="width:270px;display:block;border:1px solid #ccc;border-radius:12px">`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#e5e5e5;padding:16px;display:flex;gap:20px;width:max-content">
    ${blocos.map(([t, par]) => `<div><div style="font:600 14px system-ui;text-align:center;margin-bottom:8px">${t}</div><div style="display:flex;gap:8px">${par.map(img).join('')}</div></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/122-partes.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
