// Rascunho com motivo, "Ler de novo" e leituras em andamento (passo 57), claro e escuro.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
// Uso:   node scripts/capturar-rascunho.mjs   (no Git Bash; grava docs/capturas/57-rascunho.png)
import { chromium } from 'playwright-core';
import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const php = (...args) => execFileSync('bash', ['scripts/dc.sh', 'php', ...args], { stdio: ['ignore', 'ignore', 'inherit'] });
const blocos = [];
const conferir = (certo, oque) => {
  if (!certo) throw new Error(`Falhou: ${oque}`);
  console.log(`ok: ${oque}`);
};
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

try {
  php('../scripts/receitas-de-teste.php', 'criar');
  php('../scripts/leituras-de-teste.php', 'criar');

  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(20000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const fotografar = async (rotulo) => {
    await pagina.evaluate(() => document.fonts?.ready);
    const par = [];
    for (const tema of ['light', 'dark']) {
      await pagina.emulateMedia({ colorScheme: tema });
      await pagina.waitForTimeout(400);
      par.push(await pagina.screenshot());
    }
    await pagina.emulateMedia({ colorScheme: 'light' });
    blocos.push([rotulo, par]);
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await pagina.getByText('Lendo 1 receita…').waitFor();
  conferir(await pagina.getByRole('button', { name: 'Rascunhos 2' }).isVisible(), 'a lista conta os rascunhos e o que está sendo lido');
  await fotografar('Lista lendo');
  const antes = await pagina.locator('a:has(b)').count();
  php('../scripts/leituras-de-teste.php', 'terminar');
  await pagina.getByText('Lendo 1 receita…').waitFor({ state: 'detached' });
  await pagina.getByText('Bolo de coco').waitFor();
  conferir(await pagina.locator('a:has(b)').count() === antes + 1, 'a receita aparece sozinha, sem repetir as outras');

  await pagina.getByText('Receita do Instagram').click();
  await pagina.getByText('O Instagram pediu login para mostrar o post.').waitFor();
  await pagina.waitForLoadState('networkidle');
  await fotografar('Rascunho');
  await pagina.getByRole('button', { name: 'Ler de novo' }).tap();
  await pagina.getByText('Lendo a receita de novo…').waitFor();
  conferir(await pagina.getByRole('button', { name: 'Ler de novo' }).count() === 0, 'o botão some enquanto lê');
  await fotografar('Lendo de novo');
  php('../scripts/leituras-de-teste.php', 'terminar');
  await pagina.getByRole('heading', { name: 'Bolo de coco' }).waitFor();
  conferir(await pagina.getByText('3 ovos').isVisible() && await pagina.getByText('Rascunho', { exact: true }).count() === 0, 'o rascunho vira receita na tela aberta');

  await pagina.goto(`${base}/receitas?rascunhos=1`, { waitUntil: 'networkidle' });
  await pagina.getByText('Receita do reels da Ana').click();
  await pagina.getByRole('link', { name: 'Completar rascunho' }).click();
  await pagina.waitForURL(/\/editar$/);
  await pagina.getByRole('button', { name: 'Salvar como receita' }).click();
  await pagina.waitForURL(/\/receitas\/\d+$/);
  await pagina.getByText('Alterações salvas.').waitFor();
  conferir(await pagina.getByText('Não consegui ler o link.').count() === 0 && await pagina.getByText('Rascunho', { exact: true }).count() === 0, 'completar tira o selo e o motivo');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1600, height: 900 } });
  const img = (png) => `<img src="data:image/png;base64,${png.toString('base64')}" style="width:260px;display:block;border:1px solid #ccc;border-radius:12px">`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#e5e5e5;padding:16px;display:flex;gap:20px;width:max-content">
    ${blocos.map(([t, par]) => `<div><div style="font:600 14px system-ui;text-align:center;margin-bottom:8px">${t}</div><div style="display:flex;gap:8px">${par.map(img).join('')}</div></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/57-rascunho.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
