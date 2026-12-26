// Livro da receita (passo 47), claro e escuro: o campo "Livro" na receita nova, "Mover para outro
// livro" e o livro padrão em "Minha conta".
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar livros
// Uso:   node scripts/capturar-mover.mjs   (grava docs/capturas/47-mover.png)
// Muda o livro padrão do usuário de teste: para repetir, rode de novo os dois comandos.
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

  const familia = 'Família (exemplo)';
  const abrirNova = async () => {
    await botao('Nova receita').tap();
    await pagina.getByRole('link', { name: 'Escrever' }).tap();
  };
  const campoLivro = pagina.getByRole('button', { name: /^Livro / });

  // Com "Todos os livros", o formulário começa no livro padrão.
  await abrirNova();
  await campoLivro.waitFor();
  conferir((await campoLivro.innerText()).trim() === 'Meu livro', 'sem livro no seletor, vem o padrão');
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await pagina.getByRole('button', { name: /^Livro:/ }).tap();
  await folha.getByRole('button', { name: familia }).tap();
  await pagina.waitForURL((u) => u.searchParams.has('livro'));
  await folha.waitFor({ state: 'hidden' });
  await abrirNova();
  await campoLivro.waitFor();
  conferir((await campoLivro.innerText()).trim() === familia, 'o livro do seletor já vem escolhido');
  await pagina.fill('#titulo', 'Canjica do teste');
  await fotografar('Receita nova');
  await campoLivro.tap();
  await folha.getByRole('button', { name: 'Meu livro' }).tap();
  await folha.waitFor({ state: 'hidden' });
  await botao('Salvar como receita').tap();
  await aviso('Receita criada.').waitFor();
  conferir(await pagina.getByText('Meu livro · ').count() === 1, 'a receita foi para o livro trocado no formulário');

  await botao('Mais opções').tap();
  await pagina.getByRole('menuitem', { name: 'Mover para outro livro' }).waitFor();
  await fotografar('Menu');
  await pagina.getByRole('menuitem', { name: 'Mover para outro livro' }).tap();
  await folha.getByText('Mover para', { exact: true }).waitFor();
  conferir(await folha.getByRole('button', { name: 'Meu livro' }).count() === 0, 'o livro atual não é oferecido');
  await fotografar('Mover para');
  await folha.getByRole('button', { name: familia }).tap();
  await aviso(`Receita movida para ${familia}`).waitFor();
  await folha.waitFor({ state: 'hidden' });
  conferir(await pagina.getByText(`${familia} · `).count() === 1, 'a receita mudou de livro');
  await fotografar('Movida');

  await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
  await pagina.getByRole('button', { name: /^Livro padrão/ }).tap();
  await folha.getByText('Para onde vão as receitas').waitFor();
  await fotografar('Livro padrão');
  await folha.getByRole('button', { name: familia }).tap();
  await aviso('Livro padrão alterado.').waitFor();
  await folha.waitFor({ state: 'hidden' });
  await fotografar('Minha conta');
  await pagina.goto(`${base}/receitas/nova`, { waitUntil: 'networkidle' });
  conferir((await campoLivro.innerText()).trim() === familia, 'a receita nova passa a começar no novo padrão');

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
  const saida = resolve('docs/capturas/47-mover.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
