// Administração (passo 62): resumo, pessoas, bloquear e desbloquear, limites e saldo. Claro e escuro.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/administracao-de-teste.php criar
// Uso:   node scripts/capturar-administracao.mjs   (grava docs/capturas/62-administracao.png)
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
  const botao = (nome) => pagina.getByRole('button', { name: nome, exact: true });

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
  await pagina.getByRole('link', { name: 'Administração' }).tap();
  await pagina.getByText('Gasto estimado em').waitFor();
  conferir(await pagina.getByRole('link', { name: 'Informar o saldo da API' }).isVisible(), 'sem saldo, a tela pede um');

  await pagina.getByRole('link', { name: 'Pessoas' }).tap();
  await botao('Bloquear Bruno (exemplo)').waitFor();
  conferir(await pagina.getByText('Pessoa de Teste (você)').isVisible() && await botao('Bloquear Pessoa de Teste').count() === 0, 'a própria pessoa não tem "Bloquear"');
  await botao('Bloquear Bruno (exemplo)').tap();
  await pagina.getByRole('dialog').getByText('Bloquear Bruno (exemplo)?').waitFor();
  await fotografar('Confirmar o bloqueio');
  await pagina.getByRole('dialog').getByRole('button', { name: 'Bloquear', exact: true }).tap();
  await pagina.getByText('Acesso de Bruno (exemplo) bloqueado.').waitFor();
  await pagina.getByRole('dialog').waitFor({ state: 'hidden' });
  await fotografar('Pessoas, com um bloqueio');
  await botao('Desbloquear Bruno (exemplo)').tap();
  await pagina.getByText('Acesso de Bruno (exemplo) liberado.').waitFor();
  conferir(await botao('Bloquear Bruno (exemplo)').isVisible(), 'desbloquear volta ao normal');

  await pagina.getByRole('link', { name: 'Voltar' }).tap();
  await pagina.getByRole('link', { name: 'Limites e saldo' }).tap();
  await pagina.fill('#teto', '1,234');
  await botao('Salvar limites').tap();
  await pagina.getByText('Digite um valor de 0 a 100').waitFor();
  await fotografar('Limites, com valor recusado');
  // Salva os valores que já estavam: o banco de testes fica como antes.
  await pagina.fill('#teto', '2,00');
  await botao('Salvar limites').tap();
  await pagina.getByText('Limites salvos.').waitFor();
  conferir(await pagina.getByText('30/dia · US$ 2,00').isVisible(), 'salvar volta ao resumo com os limites');

  // O saldo: informado como 0,90, entra logo abaixo do aviso de saldo baixo; depois, 4,80.
  for (const [valor, rotulo] of [['0,90', 'Saldo baixo'], ['4,80', 'Administração, com o saldo']]) {
    await pagina.getByRole('link', { name: 'Limites e saldo' }).tap();
    await pagina.fill('#saldo', valor);
    if (valor === '4,80') {
      await pagina.locator('#saldo').scrollIntoViewIfNeeded();
      await fotografar('Informar o saldo');
    }
    await botao('Salvar saldo').tap();
    await pagina.getByText('Saldo salvo.').waitFor();
    const saldo = pagina.getByRole('link', { name: `Saldo estimado: US$ ${valor}` });
    conferir(await saldo.getAttribute('href') === 'https://platform.claude.com/spending/billing' && await saldo.getAttribute('target') === '_blank', `o saldo ${valor} abre a página oficial`);
    conferir(await pagina.getByText('Saldo baixo.').isVisible() === (valor === '0,90'), `aviso de saldo baixo certo com ${valor}`);
    await fotografar(rotulo);
  }

  await pagina.getByRole('link', { name: 'Convites' }).tap();
  await pagina.getByText('Davi (exemplo)').first().waitFor();
  await pagina.getByRole('link', { name: 'Voltar' }).tap();
  await pagina.getByText('Gasto estimado em').waitFor();
  conferir(true, 'os convites voltam para a Administração');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1900, height: 900 } });
  const img = (png) => `<img src="data:image/png;base64,${png.toString('base64')}" style="width:270px;display:block;border:1px solid #ccc;border-radius:12px">`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:auto auto auto;gap:20px;width:max-content">
    ${blocos.map(([t, par]) => `<div><div style="font:600 14px system-ui;text-align:center;margin-bottom:8px">${t}</div><div style="display:flex;gap:8px">${par.map(img).join('')}</div></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/62-administracao.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
