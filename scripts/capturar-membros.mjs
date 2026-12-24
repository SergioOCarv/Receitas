// Quem está no livro (passo 45), claro e escuro: o aviso na lista (uma vez só), o livro visto por
// um membro e pelo dono, adicionar e remover pelas folhas de baixo, e sair do livro.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar livros
// Uso:   node scripts/capturar-membros.mjs   (grava docs/capturas/45-membros.png)
// Sai do livro "Família (exemplo)" no fim: para repetir, rode de novo o receitas-de-teste.php.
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
  await aviso('Dona da Família pôs você no livro Família (exemplo).').waitFor();
  conferir(true, 'o aviso aparece na lista');
  await fotografar('Aviso na lista');
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  conferir(await aviso('pôs você').count() === 0, 'na segunda visita o aviso não aparece');

  await pagina.goto(`${base}/livros`, { waitUntil: 'networkidle' });
  await pagina.getByRole('link', { name: /Família \(exemplo\)/ }).tap();
  await pagina.getByRole('list', { name: 'Quem está no livro' }).waitFor();
  conferir(await pagina.locator('ul li').count() === 3 && await pagina.getByText('@bombocado.local').count() === 0, 'o membro vê as 3 pessoas, sem e-mails');
  conferir(await botao('Adicionar pessoa').count() === 0, 'o membro não adiciona');
  await fotografar('Visto por um membro');
  const enderecoDaFamilia = pagina.url();

  await pagina.goto(`${base}/livros`, { waitUntil: 'networkidle' });
  await botao('Novo livro').tap();
  await pagina.locator('#nome-do-livro').fill('Domingo (exemplo)');
  await botao('Criar livro').tap();
  await aviso('Livro criado.').waitFor();

  await botao('Adicionar pessoa').tap();
  await pagina.locator('#email-da-pessoa').fill('ninguem@bombocado.local');
  await botao('Adicionar').tap();
  await folha.getByText('Não há conta com esse e-mail.').waitFor();
  conferir(true, 'e-mail sem conta mostra o erro na folha');
  await fotografar('Adicionar pessoa');
  const adicionar = await botao('Adicionar').boundingBox();
  conferir(adicionar.y + adicionar.height < 380, 'o campo e o botão ficam na metade de cima, fora do teclado');
  await pagina.locator('#email-da-pessoa').fill('dono-familia@bombocado.local');
  await botao('Adicionar').tap();
  await aviso('Dona da Família entrou no livro.').waitFor();
  await folha.waitFor({ state: 'hidden' });
  await botao('Adicionar pessoa').tap();
  conferir(await pagina.locator('#email-da-pessoa').inputValue() === '', 'a folha abre vazia de novo');
  await pagina.locator('#email-da-pessoa').fill('Bia@BomBocado.local');
  await botao('Adicionar').tap();
  await aviso('Bia de Exemplo entrou no livro.').waitFor();
  await folha.waitFor({ state: 'hidden' });
  conferir(await pagina.locator('ul li').count() === 3, 'o dono adiciona duas pessoas');
  await fotografar('Visto pelo dono');

  await botao('Remover Bia de Exemplo').tap();
  await folha.getByText('As receitas que Bia de Exemplo criou').waitFor();
  await fotografar('Remover');
  await botao('Remover do livro').tap();
  await aviso('Bia de Exemplo saiu do livro.').waitFor();
  await folha.waitFor({ state: 'hidden' });
  conferir(await pagina.locator('ul li').count() === 2, 'o dono remove');

  await pagina.goto(enderecoDaFamilia, { waitUntil: 'networkidle' });
  await pagina.getByRole('link', { name: 'Sair do livro' }).tap();
  await pagina.waitForURL(/\/sair$/);
  await fotografar('Sair do livro');
  await botao('Sair do livro').tap();
  await aviso('Você saiu do livro Família (exemplo).').waitFor();
  conferir(await pagina.getByRole('link', { name: /Família \(exemplo\)/ }).count() === 0, 'o membro sai do livro');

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
  const saida = resolve('docs/capturas/45-membros.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
