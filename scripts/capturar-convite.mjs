// Percorre o aceite do convite num celular simulado e salva as três telas lado a lado:
// o convite preenchido, o app logo depois e o mesmo link aberto de novo (passo 22).
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/convites-de-teste.php link
// Uso:   node scripts/capturar-convite.mjs [--saida docs/capturas/22-convite.png]
// Depois: ...convites-de-teste.php apagar e ...usuario-teste.php apagar
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';

const i = process.argv.indexOf('--saida');
const saida = resolve(i > 0 ? process.argv[i + 1] : 'docs/capturas/22-convite.png');
const link = 'http://localhost:8085/receitas/convite/link-de-teste-das-capturas';

const navegador = await chromium.launch({ channel: 'msedge', headless: true });
try {
  const abrirCelular = () =>
    navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  const fotografar = async (pagina) => {
    await pagina.waitForLoadState('networkidle');
    await pagina.evaluate(() => document.fonts?.ready);
    return pagina.screenshot();
  };

  const celular = await abrirCelular();
  const pagina = await celular.newPage();
  await pagina.goto(link, { waitUntil: 'networkidle' });
  await pagina.fill('#password', 'senha-de-teste-123');
  await pagina.fill('#password_confirmation', 'senha-de-teste-123');
  const convite = await fotografar(pagina);

  await Promise.all([pagina.waitForURL((u) => u.pathname.endsWith('/dashboard')), pagina.click('button[type="submit"]')]);
  const dentro = await fotografar(pagina);
  console.log('Aceite no navegador: entrou em ' + new URL(pagina.url()).pathname);
  await celular.close();

  const outro = await abrirCelular();
  const segunda = await outro.newPage();
  await segunda.goto(link, { waitUntil: 'networkidle' });
  const usado = await fotografar(segunda);
  await outro.close();

  // Montagem lado a lado no próprio navegador (captura só do bloco: ver LICOES.md).
  const montagem = await navegador.newPage({ deviceScaleFactor: 2, viewport: { width: 1160, height: 500 } });
  const bloco = (titulo, png) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${titulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:360px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px 16px 24px;display:flex;gap:16px;width:max-content">
    ${bloco('1. Link do convite', convite)}${bloco('2. Depois de criar a conta', dentro)}${bloco('3. Mesmo link de novo', usado)}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(dirname(saida), { recursive: true });
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
