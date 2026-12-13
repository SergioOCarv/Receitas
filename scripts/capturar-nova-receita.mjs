// Cria uma receita pelo formulário, num celular simulado, com a foto HEIC de amostra,
// e salva três telas lado a lado: o formulário preenchido, o erro sem título e a receita
// logo depois de salvar (passos 32 e 33).
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
// Uso:   node scripts/capturar-nova-receita.mjs [--saida docs/capturas/32-nova-receita.png]
// Depois: scripts/dc.sh php ../scripts/usuario-teste.php apagar (leva a receita junto)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';

const i = process.argv.indexOf('--saida');
const saida = resolve(i > 0 ? process.argv[i + 1] : 'docs/capturas/32-nova-receita.png');
const base = 'http://localhost:8085/receitas';
const heic = resolve('sistema/tests/arquivos/amostra.heic');

const navegador = await chromium.launch({ channel: 'msedge', headless: true });
try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  const pagina = await celular.newPage();
  const fotografar = async () => {
    await pagina.waitForLoadState('networkidle');
    await pagina.evaluate(() => document.fonts?.ready);
    return pagina.screenshot();
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  // Sem título: o servidor recusa e a mensagem aparece no campo.
  await pagina.goto(`${base}/receitas/nova`, { waitUntil: 'networkidle' });
  await pagina.locator('#titulo').evaluate((campo) => campo.removeAttribute('required'));
  await pagina.click('button[type="submit"]');
  await pagina.getByText('Informe o título.').waitFor();
  const semTitulo = await fotografar();

  await pagina.fill('#titulo', 'Bolo de cenoura com cobertura');
  await pagina.getByLabel('Galeria').setInputFiles(heic);
  // O Edge não abre HEIC: nesse caso a prévia some e o formulário mostra o nome do arquivo.
  await pagina.getByText('amostra.heic').or(pagina.locator('img[alt="Prévia da foto"]')).first().waitFor();
  await pagina.fill('#porcoes', '8 fatias');
  await pagina.fill('#tempo', '50 min');
  for (const tipo of ['Doce', 'Assado', 'Sobremesa']) {
    await pagina.getByRole('button', { name: tipo, exact: false }).first().click();
  }
  await pagina.fill('#ingredientes', '3 cenouras médias\n4 ovos\n2 xícaras de açúcar\n- 1 xícara de óleo');
  await pagina.fill('#passos', '1. Bata no liquidificador.\n2. Misture a farinha.\n3. Asse por 40 minutos.');
  await pagina.evaluate(() => window.scrollTo(0, 0));
  const preenchido = await fotografar();

  await Promise.all([pagina.waitForURL((u) => /\/receitas\/\d+$/.test(u.pathname)), pagina.click('button[type="submit"]')]);
  await pagina.getByText('Receita criada.').waitFor();
  const depois = await fotografar();
  console.log('Receita criada pelo formulário, com a foto HEIC.');

  await pagina.close();
  await celular.close();

  // Montagem lado a lado no próprio navegador (captura só do bloco: ver LICOES.md).
  const montagem = await navegador.newPage({ deviceScaleFactor: 2, viewport: { width: 1160, height: 500 } });
  const bloco = (titulo, png) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${titulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:360px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px 16px 24px;display:flex;gap:16px;width:max-content">
    ${bloco('1. Formulário preenchido', preenchido)}${bloco('2. Sem título', semTitulo)}${bloco('3. Depois de salvar', depois)}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(dirname(saida), { recursive: true });
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  await montagem.close();
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
