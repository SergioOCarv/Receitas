// Faixa "Sem internet" e recados (passo 68): corta e religa a rede com o app aberto.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/conferir-aviso-sem-internet.mjs   (grava docs/capturas/68-aviso-sem-internet.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const ABERTA = 'Frango assado com batatas';
const NAO_ABERTA = 'Pão de queijo';
const GERAL = 'Sem internet. Tente de novo quando a conexão voltar.';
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
  const linha = (titulo) => pagina.locator('a', { hasText: titulo });
  const faixa = pagina.locator('p', { has: pagina.locator('b', { hasText: 'Sem internet' }) });
  const recado = (texto) => pagina.getByText(texto, { exact: true });
  const titulo = (nome) => pagina.getByRole('heading', { name: nome });
  const estrela = pagina.getByRole('button', { name: /avoritar|favoritas/ });
  const tocar = async (alvo) => { const c = await alvo.boundingBox(); await pagina.touchscreen.tap(c.x + c.width / 2, c.y + c.height / 2); };
  const semRecado = () => pagina.waitForFunction(() => !document.body.innerText.includes('Sem internet. '));
  const cortar = async () => { await celular.setOffline(true); await faixa.waitFor(); };
  const religar = async () => { await celular.setOffline(false); await faixa.waitFor({ state: 'detached' }); };
  const fotografar = async (rotulo) => {
    await pagina.evaluate(() => document.fonts?.ready);
    await pagina.waitForTimeout(300);
    blocos.push([rotulo, await pagina.screenshot()]);
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  await pagina.evaluate(() => navigator.serviceWorker.ready);
  await linha(ABERTA).tap();
  await titulo(ABERTA).waitFor();
  await pagina.waitForFunction(async () => (await caches.has('bb-app')) && (await (await caches.open('bb-receitas')).keys()).length >= 3);
  await pagina.getByLabel('Voltar para as receitas').tap();
  await linha(NAO_ABERTA).waitFor();

  // A rede cai com a lista aberta.
  await cortar();
  conferir(await linha(NAO_ABERTA).isVisible(), 'a faixa aparece e a lista continua na tela');
  await tocar(pagina.getByRole('button', { name: 'Nova receita' }));
  await recado(GERAL).waitFor();
  conferir(await pagina.getByText('Fotografar receita').count() === 0, 'o "+" explica e não abre');
  await tocar(pagina.locator('input[type="search"]'));
  await recado('Sem internet. A busca volta com a conexão.').waitFor();
  conferir(await pagina.evaluate(() => document.activeElement?.tagName !== 'INPUT'), 'a busca explica e não abre o teclado');
  await semRecado();
  await tocar(pagina.locator('button', { hasText: 'Favoritas' }));
  await recado('Sem internet. A busca volta com a conexão.').waitFor();
  conferir(true, 'os filtros explicam');
  await fotografar('Lista');
  await linha(NAO_ABERTA).tap();
  await recado(GERAL).waitFor();
  conferir(await linha(ABERTA).isVisible(), 'receita que não está no celular: recado, e a lista fica');

  // Uma receita guardada.
  await linha(ABERTA).tap();
  await titulo(ABERTA).waitFor();
  const antes = await estrela.getAttribute('aria-pressed');
  await semRecado();
  await tocar(pagina.getByRole('button', { name: 'Mais opções' }));
  await recado(GERAL).waitFor();
  conferir(await pagina.getByRole('menu').count() === 0, 'os três pontos explicam e não abrem');
  await tocar(estrela);
  await recado('Sem internet. Não deu para favoritar.').waitFor();
  conferir(await estrela.getAttribute('aria-pressed') === antes, 'a estrela explica e não muda');
  await fotografar('Receita');
  await pagina.emulateMedia({ colorScheme: 'dark' });
  await tocar(estrela);
  await fotografar('Receita, tema escuro');
  await pagina.emulateMedia({ colorScheme: 'light' });

  // A tela veio do celular: na volta da rede, o app busca a do servidor.
  await religar();
  await pagina.waitForFunction(() => !history.state?.page?.props?.semConexao);
  await tocar(estrela);
  await pagina.waitForFunction((a) => document.querySelector('[aria-pressed]')?.getAttribute('aria-pressed') !== a, antes);
  await pagina.waitForLoadState('networkidle');
  conferir(await estrela.getAttribute('aria-pressed') !== antes, 'com a rede de volta, a estrela funciona');
  await tocar(pagina.getByRole('button', { name: 'Mais opções' }));
  await pagina.getByRole('menuitem', { name: 'Editar' }).tap();
  await pagina.waitForURL(/\/editar$|\/edit$/);
  conferir(true, 'os três pontos voltam a abrir');

  // A rede cai no meio da escrita.
  await pagina.goto(`${base}/receitas/nova`, { waitUntil: 'networkidle' });
  await pagina.fill('#titulo', 'Torta escrita sem rede');
  await pagina.fill('#ingredientes', '3 ovos');
  await cortar();
  await pagina.getByRole('button', { name: 'Salvar como receita' }).tap();
  await recado(GERAL).waitFor();
  conferir(await pagina.inputValue('#titulo') === 'Torta escrita sem rede' && await pagina.inputValue('#ingredientes') === '3 ovos', 'salvar explica e o texto continua');
  await fotografar('Salvar sem internet');
  await religar();
  conferir(await pagina.inputValue('#ingredientes') === '3 ovos', 'a volta da rede não apaga o texto');
  await pagina.getByRole('button', { name: 'Salvar como receita' }).tap();
  await titulo('Torta escrita sem rede').waitFor();
  conferir(true, 'e o segundo toque salva');

  // App aberto já sem rede: a lista curta vira a inteira sozinha.
  await celular.setOffline(true);
  await pagina.goto(`${base}/`);
  await linha(ABERTA).waitFor();
  conferir(await faixa.isVisible() && await linha(NAO_ABERTA).count() === 0, 'aberto sem rede: faixa e só as guardadas');
  await religar();
  await linha(NAO_ABERTA).waitFor();
  await pagina.locator('button', { hasText: 'Favoritas' }).tap();
  await linha('Sorvete de manga').waitFor({ state: 'detached' });
  conferir(true, 'na volta, a lista vem inteira sozinha e o filtro funciona');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1500, height: 800 } });
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:16px;display:flex;gap:14px;width:max-content;font:600 14px system-ui">${blocos.map(([t, png]) => `<div><p>${t}</p><img src="data:image/png;base64,${png.toString('base64')}" style="height:570px;display:block"></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/68-aviso-sem-internet.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
