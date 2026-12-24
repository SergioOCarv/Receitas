// Copiar receita (passo 47a), claro e escuro: um membro copia a receita de outra pessoa para o
// próprio livro, e a cópia de uma receita com foto ganha uma foto própria.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar livros
// Uso:   node scripts/capturar-copiar.mjs   (grava docs/capturas/47a-copiar.png)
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

  const itemCopiar = pagina.getByRole('menuitem', { name: 'Copiar para um livro meu' });
  const copiarPara = async (livro) => {
    await botao('Mais opções').tap();
    await itemCopiar.tap();
    await folha.getByRole('button', { name: livro, exact: true }).tap();
    await aviso(`Receita copiada para ${livro}`).waitFor();
    await folha.waitFor({ state: 'hidden' });
  };

  // Receita de outra pessoa.
  await pagina.getByRole('link', { name: /Lasanha da vó/ }).first().tap();
  await pagina.getByText('Família (exemplo) · Dona da Família').waitFor();
  await botao('Mais opções').tap();
  await itemCopiar.waitFor();
  conferir(await pagina.getByRole('menuitem').count() === 1, 'na receita dos outros, o membro só copia');
  await fotografar('Menu');
  await itemCopiar.tap();
  await folha.getByText('A cópia fica no seu nome.').waitFor();
  conferir(await folha.getByRole('button', { name: /Meu livro|Família/ }).count() === 2, 'a folha oferece os dois livros');
  await fotografar('Copiar para');
  await pagina.keyboard.press('Escape');
  await folha.waitFor({ state: 'hidden' });
  await copiarPara('Meu livro');
  conferir(await pagina.getByText('Meu livro · Pessoa de Teste').count() === 1, 'a cópia é de quem copiou');
  await fotografar('Copiada');

  // Receita com foto.
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await pagina.getByRole('link', { name: /Frango assado/ }).first().tap();
  const foto = pagina.locator('article img[src*="/storage/receitas/"]').first();
  await foto.waitFor();
  const original = await foto.getAttribute('src');
  await copiarPara('Família (exemplo)');
  await foto.waitFor();
  await pagina.waitForLoadState('networkidle');
  conferir(await foto.getAttribute('src') !== original && await foto.evaluate((img) => img.complete && img.naturalWidth > 0), 'a cópia tem a própria foto, e ela abre');
  await fotografar('Copiada com foto');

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
  const saida = resolve('docs/capturas/47a-copiar.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
