// Botão de tema (C-113): troca, fica guardado, volta a seguir o celular e não pisca ao abrir.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-tema.mjs   (grava docs/capturas/113-tema.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';

const base = 'http://localhost:8085/receitas';
const blocos = [];
const conferir = (certo, oque) => {
  if (!certo) throw new Error(`Falhou: ${oque}`);
  console.log(`ok: ${oque}`);
};
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 640 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const escuro = () => pagina.evaluate(() => document.documentElement.classList.contains('dark'));
  const guardado = () => pagina.evaluate(() => localStorage.getItem('bb-tema'));
  const botao = pagina.getByRole('switch', { name: 'Modo escuro' });
  const fotografar = async (rotulo, espera = 900) => {
    await pagina.waitForTimeout(espera);
    blocos.push([rotulo, (await pagina.screenshot()).toString('base64')]);
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });

  conferir(!(await escuro()) && (await botao.getAttribute('aria-checked')) === 'false', 'sem escolha, segue o celular (claro)');
  await fotografar('Claro');
  // Anota no próprio navegador quando o tema muda: medir daqui de fora seria impreciso.
  await pagina.evaluate(() => {
    const b = document.querySelector('[role="switch"]');
    b.addEventListener('click', () => (window.toque = performance.now()));
    new MutationObserver(() => (window.troca = performance.now())).observe(document.documentElement, { attributeFilter: ['class'] });
  });
  await botao.tap();
  await fotografar('Bolinha no meio da animação', 250);
  await fotografar('Escuro');
  const demora = await pagina.evaluate(() => window.troca - window.toque);
  conferir(demora >= 700 && demora < 1100, `a bolinha se anima primeiro, e o app muda no fim (${Math.round(demora)} ms)`);
  conferir((await escuro()) && (await guardado()) === 'escuro', 'tocar troca para o escuro e guarda');
  await botao.tap();
  await botao.tap();
  await pagina.waitForTimeout(1000);
  conferir((await escuro()) && (await botao.getAttribute('aria-checked')) === 'true', 'dois toques seguidos deixam como estava');
  await botao.tap();
  await botao.tap();
  await botao.tap();
  await pagina.getByText('Frango assado com batatas').click();
  await pagina.getByLabel('Mais opções').waitFor();
  conferir(!(await escuro()), 'sair da lista no meio da animação não perde a escolha');
  await pagina.goBack();
  await botao.tap();
  await pagina.waitForTimeout(1000);
  conferir(await pagina.evaluate(() => [...document.querySelectorAll('meta[name="theme-color"]')].every((m) => m.content === '#17171B')), 'a barra do celular acompanha');
  await botao.focus();

  await pagina.getByText('Frango assado com batatas').click();
  await pagina.getByLabel('Mais opções').waitFor();
  conferir(await escuro(), 'vale também dentro da receita');
  await fotografar('A receita acompanha');
  await pagina.goBack();
  await botao.waitFor();

  // O tema já tem de estar certo antes de o app carregar: segura o JavaScript e olha.
  await pagina.route('**/build/assets/*.js', () => {});
  await pagina.goto(`${base}/receitas`, { waitUntil: 'commit' });
  await pagina.waitForFunction(() => document.body);
  conferir(await escuro(), 'ao abrir de novo, já começa escuro, sem piscar');
  await pagina.unroute('**/build/assets/*.js');
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });

  await botao.tap();
  await pagina.waitForTimeout(1000);
  conferir(!(await escuro()) && (await guardado()) === null, 'voltar ao tema do celular apaga a escolha');
  await pagina.emulateMedia({ colorScheme: 'dark' });
  await pagina.waitForTimeout(200);
  conferir(await escuro(), 'e o app volta a seguir o celular');

  const [b, p] = [await botao.boundingBox(), await pagina.getByLabel('Abrir menu').boundingBox()];
  conferir(b.x + b.width + 4 <= p.x, 'as áreas de toque do tema e da conta não se misturam');
  conferir(await pagina.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'cabe na largura');
  await pagina.setViewportSize({ width: 320, height: 640 });
  conferir(await pagina.evaluate(() => document.documentElement.scrollWidth <= innerWidth && document.querySelector('header h1').getClientRects().length === 1 && document.querySelector('header h1').offsetHeight < 45), 'cabe também num celular de 320 px');
  conferir(!erros.length, `sem erros na tela ${erros.join()}`);
  await pagina.close();
  await celular.close();

  const folha = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1500, height: 700 } });
  await folha.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:20px;display:flex;gap:16px;width:max-content">${blocos.map(([t, i]) => `<div><p style="margin:0 0 10px;font:600 15px Segoe UI;text-align:center">${t}</p><img width="300" style="border-radius:12px" src="data:image/png;base64,${i}"></div>`).join('')}</div>`);
  mkdirSync('docs/capturas', { recursive: true });
  writeFileSync('docs/capturas/113-tema.png', await folha.locator('#m').screenshot());
  await folha.close();
} finally {
  await navegador.close();
}
