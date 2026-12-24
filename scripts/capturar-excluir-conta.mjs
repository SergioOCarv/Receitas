// Excluir a própria conta (passo 48a), claro e escuro: o item nas opções, a tela, a senha errada
// e o login com o aviso.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar dono
// Uso:   node scripts/capturar-excluir-conta.mjs   (grava docs/capturas/48a-excluir-conta.png)
// EXCLUI o usuário de teste. Para limpar o que sobra, repita os dois comandos e depois os "apagar".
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

  await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
  await fotografar('Minha conta');
  await pagina.getByRole('link', { name: 'Excluir minha conta' }).tap();
  const excluir = botao('Excluir minha conta para sempre');
  await excluir.waitFor();
  await fotografar('Excluir minha conta');

  await pagina.fill('#current_password', 'senha-errada-123');
  await excluir.tap();
  await pagina.locator('form p, form [role="alert"]').filter({ hasText: /./ }).first().waitFor();
  conferir(/\/conta\/excluir$/.test(pagina.url()), 'senha errada não exclui');
  await fotografar('Senha errada');

  await pagina.fill('#current_password', 'senha-de-teste-123');
  await excluir.tap();
  await aviso('Sua conta foi excluída.').waitFor();
  conferir(/\/login$/.test(pagina.url()), 'cai no login com o aviso');
  await fotografar('Depois');
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  conferir(/\/login$/.test(pagina.url()), 'o app pede login de novo');
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await pagina.click('button[type="submit"]');
  await pagina.locator('form p').filter({ hasText: /./ }).first().waitFor();
  conferir(/\/login$/.test(pagina.url()), 'a conta não entra mais');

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
  const saida = resolve('docs/capturas/48a-excluir-conta.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
