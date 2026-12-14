// Seletor de livro (passo 41), claro e escuro: abre a folha, escolhe o compartilhado, confere os
// chips do livro, volta da receita, "Todas" mantém o livro e "Todos os livros" o solta.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar livros
// Uso:   node scripts/capturar-livros.mjs   (grava docs/capturas/41-livros.png)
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
    const erros = [];
    pagina.on('pageerror', (erro) => erros.push(erro.message));
    pagina.on('console', (m) => m.type() === 'warning' || m.type() === 'error' ? erros.push(m.text()) : null);
    const fotografar = async (rotulo) => {
      await pagina.waitForLoadState('networkidle');
      await pagina.evaluate(() => document.fonts?.ready);
      await pagina.waitForTimeout(600); // a folha de baixo termina de subir
      blocos.push([`${rotulo} (${nome})`, await pagina.screenshot()]);
    };
    const linhas = pagina.locator('a:has(b)');
    const titulos = async () => (await linhas.locator('b').allInnerTexts()).map((t) => t.replace('★', '').trim()).sort().join(' | ');
    const seletor = pagina.getByRole('button', { name: /^Livro:/ });
    const chips = async () => (await pagina.getByRole('group', { name: 'Filtros' }).getByRole('button').allInnerTexts()).map((t) => t.replace(/\s+/g, ' ').trim()).join(' | ');
    const escolher = async (rotulo, chegou) => {
      await seletor.click();
      await pagina.getByRole('dialog').getByRole('button', { name: rotulo }).click();
      await pagina.waitForURL((u) => chegou(u.searchParams));
      await pagina.getByRole('dialog').waitFor({ state: 'hidden' });
      await pagina.waitForLoadState('networkidle');
    };

    await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    const todas = await titulos();
    conferir(todas.includes('Lasanha da vó') && todas.includes('Pudim de maçã'), `${nome}: "Todos os livros" mostra os dois livros`);

    await seletor.click();
    await pagina.getByRole('dialog').waitFor();
    await fotografar('Seletor aberto');
    await pagina.keyboard.press('Escape');
    await pagina.getByRole('dialog').waitFor({ state: 'hidden' });

    await escolher('Família (exemplo)', (p) => p.has('livro'));
    conferir(await titulos() === 'Farofa de domingo | Lasanha da vó', `${nome}: o compartilhado mostra só as dele`);
    conferir(await chips() === 'Todas | ★ Favoritas | Cozido | Acompanhamento', `${nome}: os chips são os do livro`);
    await fotografar('Livro compartilhado');

    await linhas.first().click();
    await pagina.waitForURL(/\/receitas\/\d+$/);
    await pagina.getByLabel('Voltar para as receitas').click();
    await seletor.waitFor();
    await pagina.waitForLoadState('networkidle');
    conferir(await titulos() === 'Farofa de domingo | Lasanha da vó', `${nome}: a seta de voltar mantém o livro`);

    await pagina.getByRole('group', { name: 'Filtros' }).getByRole('button', { name: 'Cozido' }).click();
    await pagina.waitForURL((u) => u.searchParams.get('tipo') === 'cozido' && u.searchParams.has('livro'));
    await pagina.waitForLoadState('networkidle');
    conferir(await titulos() === 'Lasanha da vó', `${nome}: livro e tipo somam`);
    await pagina.getByRole('button', { name: 'Todas', exact: true }).click();
    await pagina.waitForURL((u) => !u.searchParams.has('tipo') && u.searchParams.has('livro'));
    await pagina.waitForLoadState('networkidle');
    conferir(await titulos() === 'Farofa de domingo | Lasanha da vó', `${nome}: "Todas" mantém o livro`);

    await escolher('Todos os livros', (p) => !p.has('livro'));
    conferir(await titulos() === todas, `${nome}: "Todos os livros" volta a mostrar tudo`);

    if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
    await pagina.close();
    await celular.close();
  }

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1600, height: 500 } });
  const bloco = ([rotulo, png]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${rotulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:300px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px;display:flex;gap:16px;width:max-content">${blocos.map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  const saida = resolve('docs/capturas/41-livros.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
