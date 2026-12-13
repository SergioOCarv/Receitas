// Capturas de editar e apagar (passo 34), claro e escuro: o menu de três pontos, o formulário
// de edição, a tela de confirmação e a lista com o aviso "Receita apagada". De passagem, testa
// no navegador tirar a foto, trocar a foto e salvar. No claro apaga uma receita com foto; no
// escuro, uma sem foto.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-editar-apagar.mjs   (grava docs/capturas/34-*.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

async function capturas(tema, titulo, mexerNaFoto) {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: tema });
  const pagina = await celular.newPage();
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const fotografar = async (opcoes = {}) => {
    await pagina.waitForLoadState('networkidle');
    await pagina.evaluate(() => document.fonts?.ready);
    await pagina.waitForTimeout(300); // fim da animação do menu
    return pagina.screenshot(opcoes);
  };
  const ir = (acao, caminho) => Promise.all([pagina.waitForURL((u) => caminho.test(u.pathname)), acao()]);
  const daReceita = /\/receitas\/\d+$/;

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await ir(() => pagina.getByText(titulo).click(), daReceita);
  await pagina.getByLabel('Mais opções').click();
  await pagina.getByRole('menuitem', { name: 'Editar' }).waitFor();
  const menu = await fotografar();

  await ir(() => pagina.getByRole('menuitem', { name: 'Editar' }).click(), /\/editar$/);
  await pagina.getByRole('heading', { name: 'Editar receita' }).waitFor();
  const formulario = await fotografar();

  if (mexerNaFoto) {
    // Tirar e salvar; depois pôr outra e salvar.
    await pagina.getByRole('button', { name: 'Tirar a foto' }).click();
    await ir(() => pagina.getByRole('button', { name: 'Salvar como receita' }).click(), daReceita);
    await pagina.getByText('Alterações salvas.').waitFor();
    if (await pagina.locator('article img').count()) throw new Error('A foto continuou depois de "Tirar a foto".');

    await pagina.getByLabel('Mais opções').click();
    await ir(() => pagina.getByRole('menuitem', { name: 'Editar' }).click(), /\/editar$/);
    await pagina.locator('input[type="file"]').setInputFiles(resolve('docs/capturas/amostra-foto.jpg'));
  }
  await ir(() => pagina.getByRole('button', { name: 'Salvar como receita' }).click(), daReceita);
  await pagina.getByText('Alterações salvas.').waitFor();
  if (mexerNaFoto) await pagina.locator('article img').waitFor();

  await pagina.getByLabel('Mais opções').click();
  await ir(() => pagina.getByRole('menuitem', { name: 'Apagar' }).click(), /\/apagar$/);
  await pagina.getByRole('heading', { name: 'Apagar esta receita?' }).waitFor();
  const confirmacao = await fotografar();

  await ir(() => pagina.getByRole('button', { name: 'Apagar receita' }).click(), /\/receitas\/receitas$/);
  await pagina.getByText('Receita apagada').waitFor();
  if (await pagina.getByText(titulo).count()) throw new Error(`"${titulo}" continua na lista.`);
  const lista = await fotografar();

  await pagina.close();
  await celular.close();
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  return { menu, formulario, confirmacao, lista };
}

async function montar(nome, blocos) {
  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1600, height: 500 } });
  const bloco = ([titulo, png]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${titulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:300px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px 16px 24px;display:flex;align-items:flex-start;gap:16px;width:max-content">
    ${blocos.map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  const saida = resolve('docs/capturas', nome);
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  await montagem.close();
  console.log('Captura salva em ' + saida);
}

try {
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  const claro = await capturas('light', 'Frango assado com batatas', true);
  const escuro = await capturas('dark', 'Sorvete de manga', false);
  const linha = (tema, c) => [
    [`Menu (${tema})`, c.menu], [`Editar (${tema})`, c.formulario],
    [`Confirmação (${tema})`, c.confirmacao], [`Lista depois (${tema})`, c.lista],
  ];
  await montar('34-claro.png', linha('claro', claro));
  await montar('34-escuro.png', linha('escuro', escuro));
} finally {
  await navegador.close();
}
