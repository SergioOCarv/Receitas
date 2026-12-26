// Indicar alguém (passo 63a): menu, formulário, aviso de envio e a lista na Administração. Claro e escuro.
// Não toca em "Convidar", que manda um e-mail de verdade.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/administracao-de-teste.php criar
// Uso:   node scripts/capturar-indicar.mjs   (grava docs/capturas/63a-indicar.png)
// Depois: administracao-de-teste.php apagar e usuario-teste.php apagar
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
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
  const fotografar = async (rotulo) => {
    await pagina.evaluate(() => document.fonts?.ready);
    conferir(await pagina.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `"${rotulo}" cabe na largura`);
    const par = [];
    for (const tema of ['light', 'dark']) {
      await pagina.emulateMedia({ colorScheme: tema });
      await pagina.waitForTimeout(400);
      par.push(await pagina.screenshot());
    }
    await pagina.emulateMedia({ colorScheme: 'light' });
    blocos.push([rotulo, par]);
  };
  const enviar = pagina.getByRole('button', { name: 'Enviar indicação' });

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
  await pagina.getByRole('link', { name: 'Indicar alguém' }).tap();
  await enviar.waitFor();
  await enviar.tap();
  await pagina.getByText('Informe o nome.').waitFor();
  conferir(await pagina.getByText('Informe o e-mail.').isVisible(), 'campos vazios são recusados em português');
  await pagina.fill('#nome', 'Elisa (exemplo)');
  await pagina.fill('#email', 'elisa@admin.bombocado.local');
  await fotografar('Formulário, com os avisos de campo vazio');
  await enviar.tap();
  await pagina.getByText('Indicação enviada. O administrador vai analisar.').waitFor();
  await fotografar('Depois de enviar');

  await pagina.getByRole('link', { name: 'Administração' }).tap();
  await pagina.getByText('2 indicações pendentes').waitFor({ state: 'attached' });
  await fotografar('Administração, com o selo');
  await pagina.getByRole('link', { name: 'Convites e indicações' }).tap();
  await pagina.getByRole('button', { name: 'Convidar Elisa (exemplo)' }).waitFor();
  await fotografar('Indicações na tela de convites');
  await pagina.getByRole('button', { name: 'Recusar Elisa (exemplo)' }).tap();
  await pagina.getByText('Indicação de Elisa (exemplo) recusada.').waitFor();
  conferir(await pagina.getByRole('button', { name: 'Convidar Elisa (exemplo)' }).count() === 0, 'a recusada sai da lista');
  conferir(await pagina.getByRole('button', { name: 'Convidar Fábio (exemplo)' }).isVisible(), 'a outra continua');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1300, height: 900 } });
  const img = (png) => `<img src="data:image/png;base64,${png.toString('base64')}" style="width:270px;display:block;border:1px solid #ccc;border-radius:12px">`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:auto auto;gap:20px;width:max-content">
    ${blocos.map(([t, par]) => `<div><div style="font:600 14px system-ui;text-align:center;margin-bottom:8px">${t}</div><div style="display:flex;gap:8px">${par.map(img).join('')}</div></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/63a-indicar.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
