// Tirar uma receita do livro (passo 46), claro e escuro: o menu de três pontos na receita de um
// membro, a folha de confirmação e a volta à lista.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar dono
// Uso:   node scripts/capturar-tirar-do-livro.mjs   (grava docs/capturas/46-tirar-do-livro.png)
// Tira a receita do livro no fim: para repetir, rode de novo o receitas-de-teste.php.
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
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  pagina.on('console', (m) => m.type() === 'warning' || m.type() === 'error' ? erros.push(m.text()) : null);
  // Cada tela sai nos dois temas: o app segue o tema do celular na hora.
  const fotografar = async (rotulo) => {
    await pagina.waitForLoadState('networkidle');
    await pagina.evaluate(() => document.fonts?.ready);
    const par = [];
    for (const tema of ['light', 'dark']) {
      await pagina.emulateMedia({ colorScheme: tema });
      await pagina.waitForTimeout(500);
      par.push(await pagina.screenshot());
    }
    await pagina.emulateMedia({ colorScheme: 'light' });
    blocos.push([rotulo, par]);
  };
  const botao = (nome) => pagina.getByRole('button', { name: nome, exact: true });
  const folha = pagina.getByRole('dialog');
  const aviso = (texto) => pagina.getByRole('status').filter({ hasText: texto });

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  const daBia = pagina.getByRole('link', { name: /Bolo de fubá da Bia/ });
  const itemTirar = pagina.getByRole('menuitem', { name: 'Tirar do livro' });

  // Na receita dele mesmo, o menu não oferece "Tirar do livro".
  await pagina.getByRole('link', { name: /Pudim de maçã/ }).first().tap();
  await botao('Mais opções').tap();
  await pagina.getByRole('menuitem', { name: 'Editar' }).waitFor();
  conferir(await itemTirar.count() === 0, 'na própria receita não aparece "Tirar do livro"');

  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await daBia.first().tap();
  await botao('Mais opções').tap();
  await itemTirar.waitFor();
  conferir(await pagina.getByRole('menuitem').count() === 2, 'na receita da Bia, o menu só tem "Copiar" e "Tirar do livro"');
  await fotografar('Menu');

  await itemTirar.tap();
  await folha.getByText('A receita volta para o livro pessoal de Bia de Exemplo. Ela não é apagada.').waitFor();
  await fotografar('Confirmação');
  await botao('Cancelar').tap();
  await folha.waitFor({ state: 'hidden' });
  conferir(/\/receitas\/\d+$/.test(pagina.url()), 'cancelar fica na receita');

  await botao('Mais opções').tap();
  await itemTirar.tap();
  await folha.waitFor();
  await botao('Tirar do livro').tap();
  await aviso('Receita tirada do livro').waitFor();
  conferir(await daBia.count() === 0, 'a receita sai da lista do dono');
  await fotografar('De volta à lista');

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
  const saida = resolve('docs/capturas/46-tirar-do-livro.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
