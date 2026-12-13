// Capturas da tela da receita (passo 33), claro e escuro, abrindo cada receita pela lista:
// com foto, sem foto, a lista e a página inteira de uma receita com 20 ingredientes.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-receita.mjs   (grava docs/capturas/33-*.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

async function capturas(tema) {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: tema });
  const pagina = await celular.newPage();
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const fotografar = async (opcoes = {}) => {
    await pagina.waitForLoadState('networkidle');
    await pagina.evaluate(() => document.fonts?.ready);
    return pagina.screenshot(opcoes);
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  const abrir = async (titulo) => {
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await Promise.all([pagina.waitForURL((u) => /\/receitas\/\d+$/.test(u.pathname)), pagina.getByText(titulo).click()]);
    await pagina.getByRole('heading', { name: titulo }).waitFor();
  };

  await abrir('Frango assado com batatas');
  const comFoto = await fotografar();
  await abrir('Sorvete de manga');
  const semFoto = await fotografar();
  const inteira = await fotografar({ fullPage: true });
  await pagina.getByLabel('Voltar para as receitas').click();
  await pagina.waitForURL((u) => u.pathname.endsWith('/receitas'));
  const lista = await fotografar();

  await pagina.close();
  await celular.close();
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  return { comFoto, semFoto, lista, inteira };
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
  const claro = await capturas('light');
  const escuro = await capturas('dark');
  await montar('33-receita.png', [
    ['Com foto (claro)', claro.comFoto], ['Sem foto (claro)', claro.semFoto],
    ['Com foto (escuro)', escuro.comFoto], ['Sem foto (escuro)', escuro.semFoto],
  ]);
  await montar('33-rolagem-e-lista.png', [
    ['20 ingredientes (claro)', claro.inteira], ['20 ingredientes (escuro)', escuro.inteira],
    ['Lista (claro)', claro.lista], ['Lista (escuro)', escuro.lista],
  ]);
} finally {
  await navegador.close();
}
