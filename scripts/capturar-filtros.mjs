// Filtros em chips (passo 40), claro e escuro: tipo, favoritas, soma dos dois com a busca,
// voltar da receita, chip ativo à vista, filtro sem resultado e "Ver todas".
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-filtros.mjs   (grava docs/capturas/40-filtros.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
const blocos = [];
const conferir = (certo, oque) => {
  if (!certo) throw new Error(`Falhou: ${oque}`);
  console.log(`ok: ${oque}`);
};

try {
  for (const [tema, nome] of [['light', 'claro'], ['dark', 'escuro']]) {
    const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: tema });
    const pagina = await celular.newPage();
    const erros = [];
    pagina.on('pageerror', (erro) => erros.push(erro.message));
    const fotografar = async (rotulo) => {
      await pagina.waitForLoadState('networkidle');
      await pagina.evaluate(() => document.fonts?.ready);
      blocos.push([`${rotulo} (${nome})`, await pagina.screenshot()]);
    };
    const linhas = pagina.locator('a:has(b)');
    const titulos = async () => (await linhas.locator('b').allInnerTexts()).map((t) => t.replace('★', '').trim()).sort().join(' | ');
    const chip = (rotulo) => pagina.getByRole('group', { name: 'Filtros' }).getByRole('button', { name: rotulo });
    const tocar = async (rotulo, chegou) => {
      await chip(rotulo).click();
      await pagina.waitForURL((u) => chegou(u.searchParams));
      await pagina.waitForLoadState('networkidle');
    };
    const chipVisivel = async (rotulo) => {
      const caixa = await chip(rotulo).boundingBox();
      return caixa.x >= 0 && caixa.x + caixa.width <= 360;
    };

    await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    const todas = await titulos();

    await tocar('Assado', (p) => p.get('tipo') === 'assado');
    conferir(await titulos() === 'Frango assado com batatas | Pão de queijo', `${nome}: o tipo "Assado" filtra`);
    conferir(await chip('Assado').getAttribute('aria-pressed') === 'true', `${nome}: o chip ativo fica marcado`);
    await fotografar('Por tipo');

    await linhas.first().click();
    await pagina.waitForURL(/\/receitas\/\d+$/);
    await pagina.getByLabel('Voltar para as receitas').click();
    await chip('Assado').waitFor();
    await pagina.waitForLoadState('networkidle');
    conferir(await titulos() === 'Frango assado com batatas | Pão de queijo', `${nome}: a seta de voltar mantém o filtro`);

    await tocar('Assado', (p) => !p.has('tipo'));
    conferir(await titulos() === todas, `${nome}: tocar no chip ativo solta o filtro`);

    await tocar('Favoritas', (p) => p.get('favoritas') === '1');
    conferir(await titulos() === 'Frango assado com batatas | Pão de queijo', `${nome}: "Favoritas" filtra`);
    await fotografar('Favoritas');

    // Dois toques seguidos, sem esperar o servidor: os dois filtros somam.
    await chip('Favoritas').click();
    await chip('Favoritas').click();
    await chip('Lanche').click();
    await pagina.waitForURL((u) => u.searchParams.get('tipo') === 'lanche' && u.searchParams.get('favoritas') === '1');
    await pagina.waitForLoadState('networkidle');
    conferir(await titulos() === 'Pão de queijo', `${nome}: toques seguidos somam os filtros`);

    await pagina.getByRole('searchbox').fill('frango');
    await pagina.waitForURL((u) => u.searchParams.get('busca') === 'frango' && u.searchParams.get('tipo') === 'lanche');
    await pagina.getByRole('heading', { name: 'Nenhuma receita neste filtro' }).waitFor();
    await fotografar('Sem resultado');
    await pagina.getByRole('button', { name: 'Ver todas' }).click();
    await pagina.waitForURL((u) => u.search === '');
    await pagina.waitForLoadState('networkidle');
    conferir(await titulos() === todas && await pagina.getByRole('searchbox').inputValue() === '', `${nome}: "Ver todas" limpa filtros e busca`);

    // O último chip da faixa, ao abrir a lista já filtrada.
    await pagina.goto(`${base}/receitas?tipo=prato-principal`, { waitUntil: 'networkidle' });
    conferir(await chipVisivel('Prato principal'), `${nome}: o chip ativo aparece na tela ao abrir filtrado`);
    await tocar('Todas', (p) => !p.has('tipo'));

    // Desmarcar a estrela com o filtro "Favoritas" e voltar pelo botão do celular.
    await tocar('Favoritas', (p) => p.get('favoritas') === '1');
    await linhas.filter({ hasText: 'Pão de queijo' }).click();
    await pagina.waitForURL(/\/receitas\/\d+$/);
    await Promise.all([pagina.waitForResponse((r) => r.url().endsWith('/favorito')), pagina.getByRole('button', { name: 'Tirar das favoritas' }).click()]);
    await pagina.waitForTimeout(1500); // a resposta do servidor tem de chegar antes do "voltar"
    await pagina.goBack();
    await chip('Favoritas').waitFor();
    await pagina.waitForTimeout(1000);
    console.log(`${nome}: depois de desmarcar e usar o "voltar" do celular, a lista mostra: ${await titulos()}`);
    // Repõe a estrela para o outro tema.
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await linhas.filter({ hasText: 'Pão de queijo' }).click();
    await pagina.waitForURL(/\/receitas\/\d+$/);
    await Promise.all([pagina.waitForResponse((r) => r.url().endsWith('/favorito')), pagina.getByRole('button', { name: 'Favoritar' }).click()]);
    await pagina.waitForTimeout(1500);

    if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
    await pagina.close();
    await celular.close();
  }

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1600, height: 500 } });
  const bloco = ([rotulo, png]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${rotulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:300px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:repeat(3,max-content);gap:16px;width:max-content">${blocos.map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  const saida = resolve('docs/capturas/40-filtros.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
