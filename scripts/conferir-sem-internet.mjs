// Receitas abertas ficam no celular (passo 67): abre duas, corta a rede e confere; depois, apaga e sai da conta.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/conferir-sem-internet.mjs   (grava docs/capturas/67-sem-internet.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const FOTO = 'Frango assado com batatas';
const SEM_FOTO = 'Sorvete de manga';
const NAO_ABERTA = 'Pão de queijo';
const blocos = [];
const conferir = (certo, oque) => {
  if (!certo) throw new Error(`Falhou: ${oque}`);
  console.log(`ok: ${oque}`);
};
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  let pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const linha = (titulo) => pagina.locator('a', { hasText: titulo });
  const guardado = (nome) => pagina.evaluate(async (n) => (await caches.has(n)) ? (await (await caches.open(n)).keys()).map((k) => k.url) : [], nome);
  const esperar = async (oque, pronto) => {
    for (let i = 0; i < 60; i++) { if (await pronto()) return conferir(true, oque); await pagina.waitForTimeout(250); }
    throw new Error(`Falhou: ${oque}`);
  };
  const receitas = async () => (await guardado('bb-receitas')).filter((url) => /bb-receitas\/\d+$/.test(url)).length;
  const entrar = async () => {
    await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  };
  const fotografar = async (rotulo) => {
    await pagina.evaluate(() => document.fonts?.ready);
    await pagina.waitForTimeout(300);
    blocos.push([rotulo, await pagina.screenshot()]);
  };

  await entrar();
  await pagina.evaluate(() => navigator.serviceWorker.ready);
  for (const titulo of [FOTO, SEM_FOTO]) {
    await linha(titulo).tap();
    await pagina.getByRole('heading', { name: titulo }).waitFor();
    await pagina.getByLabel('Voltar para as receitas').tap();
    await linha(NAO_ABERTA).waitFor();
  }
  await esperar('as duas receitas abertas foram guardadas', async () => (await receitas()) === 2);
  await esperar('o app foi guardado', async () => (await guardado('bb-app')).some((url) => url.endsWith('/sem-conexao')));
  const semDados = await pagina.evaluate(async () => { const c = await caches.open('bb-app'); const k = (await c.keys()).find((x) => x.url.endsWith('/sem-conexao')); return !(await (await c.match(k)).text()).includes('teste@bombocado.local'); });
  conferir(semDados, 'a página base não leva dado de ninguém');

  // App fechado e aberto de novo, sem rede. O cache comum do navegador sai, para só valer o que o app guardou.
  await pagina.close();
  await celular.setOffline(true);
  pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const cdp = await celular.newCDPSession(pagina);
  await cdp.send('Network.clearBrowserCache');
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  await pagina.goto(`${base}/`);
  await linha(FOTO).waitFor();
  conferir(await fetchFalha(pagina), 'a rede está mesmo cortada');
  conferir(await linha(NAO_ABERTA).count() === 0 && await linha(SEM_FOTO).isVisible(), 'a lista mostra só as que abrem');
  await fotografar('Lista, sem internet');
  await linha(FOTO).tap();
  await pagina.getByRole('heading', { name: FOTO }).waitFor();
  await pagina.waitForFunction(() => document.querySelector('article img')?.naturalWidth > 0);
  conferir(true, 'a receita abre com a foto');
  conferir(await pagina.evaluate(() => document.fonts.check('700 20px Unbounded')), 'as letras do app estão guardadas');
  await fotografar('Receita, sem internet');
  await pagina.reload();
  await pagina.getByRole('heading', { name: FOTO }).waitFor();
  conferir(true, 'recarregar também funciona');
  await pagina.getByLabel('Voltar para as receitas').tap();
  await linha(SEM_FOTO).tap();
  await pagina.getByRole('heading', { name: SEM_FOTO }).waitFor();
  await pagina.goto(`${base}/conta`);
  await pagina.getByRole('heading', { name: 'Sem internet' }).waitFor();
  await fotografar('Tela que precisa de conexão');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);

  // De volta à rede: apagar tira do celular; sair tira tudo.
  await celular.setOffline(false);
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  conferir(await linha(NAO_ABERTA).isVisible(), 'com internet, a lista volta inteira');
  await linha(SEM_FOTO).tap();
  await pagina.getByRole('button', { name: 'Mais opções' }).tap();
  await pagina.getByRole('menuitem', { name: 'Apagar' }).tap();
  await pagina.waitForURL(/\/apagar$/);
  await pagina.getByRole('button', { name: /^Apagar/ }).tap();
  await linha(FOTO).waitFor();
  await esperar('a apagada saiu do celular', async () => (await receitas()) === 1);
  await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
  await pagina.getByRole('button', { name: 'Sair' }).tap();
  await pagina.waitForURL(/\/login$/);
  await esperar('sair da conta apaga as receitas do celular', async () => (await guardado('bb-receitas')).length === 0);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1300, height: 800 } });
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:16px;display:flex;gap:14px;width:max-content;font:600 14px system-ui">${blocos.map(([t, png]) => `<div><p>${t}</p><img src="data:image/png;base64,${png.toString('base64')}" style="height:570px;display:block"></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/67-sem-internet.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}

/** Um endereço que o app não guarda precisa falhar. */
function fetchFalha(pagina) {
  return pagina.evaluate((b) => fetch(`${b}/build/manifest.json?${Date.now()}`, { cache: 'no-store' }).then(() => false, () => true), base);
}
