// Lixeira (passo 34a): apaga e desfaz, apaga duas receitas, fotografa "Apagadas recentemente"
// (claro e escuro) e a confirmação de apagar de vez, restaura uma e apaga a outra de vez.
// De passagem, confere que o "Desfazer" não duplica a lista.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-lixeira.mjs   (grava docs/capturas/34a-lixeira.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
const blocos = [];

try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  const pagina = await celular.newPage();
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));

  const fotografar = async (titulo) => {
    await pagina.waitForLoadState('networkidle');
    await pagina.evaluate(() => document.fonts?.ready);
    blocos.push([titulo, await pagina.screenshot()]);
  };
  const ir = (acao, caminho) => Promise.all([pagina.waitForURL((u) => caminho.test(u.pathname)), acao()]);
  const naLista = /\/receitas\/receitas$/;
  const naLixeira = /\/conta\/apagadas$/;
  const linhas = () => pagina.locator('a[href*="/receitas/receitas/"]').count();

  const apagar = async (titulo) => {
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await ir(() => pagina.getByText(titulo).click(), /\/receitas\/\d+$/);
    await pagina.getByLabel('Mais opções').click();
    await ir(() => pagina.getByRole('menuitem', { name: 'Apagar' }).click(), /\/apagar$/);
    await ir(() => pagina.getByRole('button', { name: 'Apagar receita' }).click(), naLista);
    await pagina.getByText('Receita apagada').waitFor();
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  // Desfazer na própria lista.
  await apagar('Pão de queijo');
  const depoisDeApagar = await linhas();
  await fotografar('1. Aviso com "Desfazer"');
  await pagina.getByRole('button', { name: 'Desfazer' }).click();
  await pagina.getByText('Receita restaurada.').waitFor();
  if ((await linhas()) !== depoisDeApagar + 1) throw new Error(`A lista ficou com ${await linhas()} linhas; eram ${depoisDeApagar} antes de desfazer.`);
  await fotografar('2. Depois de desfazer');

  await apagar('Pão de queijo');
  await apagar('Sorvete de manga');

  await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
  await fotografar('3. Minha conta');
  await ir(() => pagina.getByText('Apagadas recentemente').click(), naLixeira);
  await fotografar('4. Apagadas (claro)');
  await pagina.emulateMedia({ colorScheme: 'dark' });
  await fotografar('5. Apagadas (escuro)');
  await pagina.emulateMedia({ colorScheme: 'light' });

  const linhaDe = (titulo) => pagina.locator('li', { hasText: titulo });
  await ir(() => linhaDe('Sorvete de manga').getByText('Apagar de vez').click(), /\/de-vez$/);
  await pagina.getByText('Não tem volta.').waitFor();
  await fotografar('6. Apagar de vez');
  await ir(() => pagina.getByRole('button', { name: 'Apagar de vez' }).click(), naLixeira);
  await pagina.getByText('Receita apagada de vez.').waitFor();

  await linhaDe('Pão de queijo').getByRole('button', { name: 'Restaurar' }).click();
  await pagina.getByText('Receita restaurada.').waitFor();
  await pagina.getByText('Nada apagado nos últimos 30 dias').waitFor();
  await fotografar('7. Vazia');

  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1300, height: 500 } });
  const bloco = ([titulo, png]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${titulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:280px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:repeat(4,280px);gap:16px;width:max-content">
    ${blocos.map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  const saida = resolve('docs/capturas/34a-lixeira.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
