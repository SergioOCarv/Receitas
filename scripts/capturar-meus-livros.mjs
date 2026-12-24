// "Meus livros" (passo 44), claro e escuro: chega pelas opções da conta, cria um livro, renomeia
// pelo menu, apaga e confere que a tela continua respondendo ao toque depois do menu e da folha.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar livros
// Uso:   node scripts/capturar-meus-livros.mjs   (grava docs/capturas/44-meus-livros.png)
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
  for (const [tema, nome] of [['light', 'claro'], ['dark', 'escuro']]) {
    const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: tema });
    const pagina = await celular.newPage();
    pagina.setDefaultTimeout(15000);
    const erros = [];
    pagina.on('pageerror', (erro) => erros.push(erro.message));
    pagina.on('console', (m) => m.type() === 'warning' || m.type() === 'error' ? erros.push(m.text()) : null);
    const fotografar = async (rotulo) => {
      await pagina.waitForLoadState('networkidle');
      await pagina.evaluate(() => document.fonts?.ready);
      await pagina.waitForTimeout(600); // a folha de baixo termina de subir
      blocos.push([`${rotulo} (${nome})`, await pagina.screenshot()]);
    };
    const aviso = () => pagina.getByRole('status').innerText();
    const titulo = () => pagina.locator('h1').innerText();

    await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

    await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
    await pagina.getByRole('link', { name: 'Meus livros' }).tap();
    await pagina.waitForURL(/\/livros$/);
    await fotografar('Meus livros');

    await pagina.getByRole('button', { name: 'Novo livro' }).tap();
    await pagina.locator('#nome-do-livro').fill('Trabalho (exemplo)');
    await fotografar('Novo livro');
    const criar = await pagina.getByRole('button', { name: 'Criar livro' }).boundingBox();
    conferir(criar.y + criar.height < 380, `${nome}: o campo e o botão ficam na metade de cima, fora do teclado`);
    await pagina.getByRole('button', { name: 'Criar livro' }).tap();
    await pagina.waitForURL(/\/livros\/\d+$/);
    await pagina.getByRole('status').waitFor();
    conferir(await aviso() === 'Livro criado.' && await titulo() === 'Trabalho (exemplo)', `${nome}: cria o livro e abre a tela dele`);

    await pagina.getByRole('button', { name: 'Mais opções' }).tap();
    await pagina.getByRole('menuitem', { name: 'Renomear livro' }).waitFor();
    await fotografar('Menu do livro');
    await pagina.getByRole('menuitem', { name: 'Renomear livro' }).tap();
    const campo = pagina.locator('#nome-do-livro');
    conferir(await campo.inputValue() === 'Trabalho (exemplo)', `${nome}: renomear já vem com o nome`);
    await campo.fill('Escritório (exemplo)');
    await pagina.getByRole('button', { name: 'Salvar' }).tap();
    await pagina.getByRole('dialog').waitFor({ state: 'hidden' });
    await pagina.getByRole('heading', { name: 'Escritório (exemplo)' }).waitFor();
    conferir(await aviso() === 'Livro renomeado.', `${nome}: renomeia`);

    // O menu seguido da folha não pode deixar a tela travada.
    await pagina.getByRole('button', { name: 'Mais opções' }).tap();
    await pagina.getByRole('menuitem', { name: 'Apagar livro' }).tap();
    await pagina.waitForURL(/\/apagar$/);
    await fotografar('Apagar livro');
    await pagina.getByRole('button', { name: 'Apagar livro' }).tap();
    await pagina.waitForURL(/\/livros$/);
    await pagina.getByRole('status').waitFor();
    conferir(await aviso() === 'Livro apagado.' && await pagina.getByText('Escritório (exemplo)').count() === 0, `${nome}: apaga o livro`);

    // Nome repetido: o erro aparece na própria folha.
    await pagina.getByRole('button', { name: 'Novo livro' }).tap();
    await pagina.locator('#nome-do-livro').fill('meu livro');
    await pagina.getByRole('button', { name: 'Criar livro' }).tap();
    await pagina.getByText('Você já tem um livro com esse nome.').waitFor();
    conferir(true, `${nome}: nome repetido mostra o erro`);
    await pagina.keyboard.press('Escape');
    await pagina.getByRole('dialog').waitFor({ state: 'hidden' });

    await pagina.getByRole('link', { name: /Família \(exemplo\)/ }).tap();
    await pagina.waitForURL(/\/livros\/\d+$/);
    conferir(await pagina.getByRole('button', { name: 'Mais opções' }).count() === 0, `${nome}: membro não vê os três pontos`);
    await fotografar('Livro de outra pessoa');

    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await pagina.getByRole('button', { name: /^Livro:/ }).tap();
    await pagina.getByRole('link', { name: 'Gerenciar livros' }).waitFor();
    await fotografar('Seletor');
    await pagina.getByRole('link', { name: 'Gerenciar livros' }).tap();
    await pagina.waitForURL(/\/livros$/);
    conferir(true, `${nome}: "Gerenciar livros" abre Meus livros`);

    if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
    await pagina.close();
    await celular.close();
  }

  const montagem = await navegador.newPage({ deviceScaleFactor: 1, viewport: { width: 1900, height: 900 } });
  const bloco = ([rotulo, png]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${rotulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:280px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:repeat(6,280px);gap:16px;width:max-content">${blocos.map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  const saida = resolve('docs/capturas/44-meus-livros.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
