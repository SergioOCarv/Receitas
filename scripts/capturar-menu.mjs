// Menu da foto (C-124): abre com as descrições, leva a cada tela, volta para a lista, fecha e sai.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
//        scripts/dc.sh php ../scripts/administracao-de-teste.php criar
// Uso:   node scripts/capturar-menu.mjs   (grava docs/capturas/124-menu.png)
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
  let pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const botaoAbrir = () => pagina.getByRole('button', { name: 'Abrir menu' });
  const fechar = pagina.getByRole('button', { name: 'Fechar menu' });
  const oMenu = () => pagina.getByRole('navigation', { name: 'Menu' });
  let [abrir, menu] = [botaoAbrir(), oMenu()];
  const opcoes = () => menu.locator('.opcao').evaluateAll((l) => l.filter((o) => o.checkVisibility({ visibilityProperty: true })).map((o) => o.innerText.trim()));
  const fotografar = async (rotulo, espera = 900) => {
    await pagina.waitForTimeout(espera);
    blocos.push([rotulo, (await pagina.screenshot()).toString('base64')]);
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });

  conferir((await opcoes()).length === 0, 'fechado, nenhuma opção aparece');
  await fotografar('Fechado');
  await abrir.tap();
  await fotografar('Abrindo', 170);
  await fotografar('Aberto');
  conferir((await opcoes()).join() === 'Minha conta,Meus livros,Indicar alguém,Apagadas recentemente,Perguntas frequentes,Administração,Sair', 'as 7 descrições aparecem ao tocar na foto');
  const caixas = await menu.locator('.opcao').evaluateAll((l) => l.map((o) => o.getBoundingClientRect().toJSON()));
  conferir(caixas.every((c, i) => c.height >= 44 && c.left >= 0 && c.right <= 360 && (!i || c.top >= caixas[i - 1].bottom)), 'cada opção tem área para o dedo e cabe na tela');
  const vidro = await menu.locator('.barra').evaluate((b) => b.getBoundingClientRect().toJSON());
  conferir(vidro.bottom >= caixas.at(-1).bottom && vidro.bottom <= caixas.at(-1).bottom + 12, 'o vidro termina logo depois de "Sair"');

  await fechar.tap();
  await pagina.waitForTimeout(500);
  conferir((await opcoes()).length === 0, 'o X fecha');
  await abrir.tap();
  await pagina.waitForTimeout(500);
  await pagina.touchscreen.tap(60, 600);
  await pagina.waitForTimeout(500);
  conferir((await opcoes()).length === 0 && pagina.url().endsWith('/receitas/receitas'), 'tocar fora fecha, sem abrir a receita que está atrás');
  await abrir.tap();
  conferir(await pagina.evaluate(() => 'CloseWatcher' in window), 'o navegador tem o CloseWatcher ("voltar" do celular)');
  await pagina.keyboard.press('Escape');
  await pagina.waitForTimeout(500);
  conferir((await opcoes()).length === 0, 'o pedido de fechar do sistema (Esc aqui, "voltar" no Android) fecha');

  await pagina.goto(`${base}/receitas?busca=frango`, { waitUntil: 'networkidle' });
  const daLista = pagina.url();
  for (const [texto, titulo] of [['Meus livros'], ['Indicar alguém'], ['Apagadas recentemente'], ['Perguntas frequentes'], ['Administração']].map(([t]) => [t, t])) {
    await abrir.tap();
    // Alterna entre tocar na descrição e no ícone.
    await menu.locator('.opcao', { hasText: texto }).locator(texto.length % 2 ? '.etiqueta' : '.icone').tap();
    await pagina.getByRole('heading', { name: titulo, level: 1 }).waitFor();
    await pagina.getByLabel('Voltar', { exact: true }).tap();
    await abrir.waitFor();
    conferir(pagina.url() === daLista, `"${texto}" abre, e a seta volta para a lista com a busca`);
  }
  await abrir.tap();
  await menu.getByText('Minha conta').tap();
  await pagina.getByRole('heading', { name: 'Minha conta', level: 1 }).waitFor();
  await pagina.getByText('Meus livros').tap();
  await pagina.getByRole('heading', { name: 'Meus livros', level: 1 }).waitFor();
  await pagina.getByLabel('Voltar', { exact: true }).tap();
  await pagina.getByRole('heading', { name: 'Minha conta', level: 1 }).waitFor();
  conferir(true, 'por "Minha conta", a seta continua voltando para ela');

  await pagina.emulateMedia({ colorScheme: 'dark' });
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await abrir.tap();
  await fotografar('Escuro');
  await celular.setOffline(true);
  await menu.getByText('Meus livros').tap();
  await pagina.getByText('Sem internet. Tente de novo').waitFor();
  conferir(true, 'sem internet, o toque mostra o recado');
  await celular.setOffline(false);

  // Outra aba, com a mesma entrada e sem o service worker, que busca a página sem passar pelo route().
  const pequeno = await navegador.newContext({ viewport: { width: 320, height: 568 }, isMobile: true, hasTouch: true, locale: 'pt-BR', serviceWorkers: 'block', storageState: await celular.storageState() });
  await celular.close();
  pagina = await pequeno.newPage();
  [abrir, menu] = [botaoAbrir(), oMenu()];
  pagina.setDefaultTimeout(15000);
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  await pagina.route('**/receitas/receitas', async (rota) => {
    const resposta = await rota.fetch();
    await rota.fulfill({ response: resposta, body: (await resposta.text()).replace(/&quot;e_admin&quot;:true/, '&quot;e_admin&quot;:false') });
  });
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await abrir.focus();
  await pagina.keyboard.press('Enter');
  await pagina.waitForTimeout(700);
  conferir((await opcoes()).length === 6 && !(await opcoes()).includes('Administração'), 'quem não é administrador não vê "Administração"');
  await pagina.keyboard.press('ArrowDown');
  conferir((await pagina.evaluate(() => document.activeElement.innerText.trim())) === 'Meus livros', 'pelo teclado, foca a primeira opção e as setas andam');
  conferir(await menu.locator('.opcao').evaluateAll((l) => l.every((o) => o.getBoundingClientRect().left >= 0 && o.getBoundingClientRect().bottom <= innerHeight)), 'cabe num celular de 320 x 568');
  await pagina.unroute('**/receitas/receitas');

  await menu.getByText('Sair').tap();
  await pagina.locator('#email').waitFor();
  conferir(true, '"Sair" sai da conta');
  conferir(!erros.length, `sem erros na tela ${erros.join()}`);
  await pequeno.close();

  const folha = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1500, height: 700 } });
  await folha.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:20px;display:flex;gap:16px;width:max-content">${blocos.map(([t, i]) => `<div><p style="margin:0 0 10px;font:600 15px Segoe UI;text-align:center">${t}</p><img width="300" style="border-radius:12px" src="data:image/png;base64,${i}"></div>`).join('')}</div>`);
  mkdirSync('docs/capturas', { recursive: true });
  writeFileSync('docs/capturas/124-menu.png', await folha.locator('#m').screenshot());
} finally {
  await navegador.close();
}
