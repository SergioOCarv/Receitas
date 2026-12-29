// Receita em letra cursiva (C-125 e C-128), claro e escuro: lida pela IA, conferida, sem cota, só com a foto, filtro e
// o limite na Administração.
// A leitura é simulada pelo leituras-de-teste.php (sem IA).
//
// Antes: usuario-teste.php criar, receitas-de-teste.php criar e administracao-de-teste.php criar (com scripts/dc.sh php ../scripts/<arquivo>)
// Uso:   node scripts/capturar-letra-cursiva.mjs   (no Git Bash; grava docs/capturas/128-ler-letra-cursiva.png)
// Depois: administracao-de-teste.php apagar, receitas-de-teste.php apagar e usuario-teste.php apagar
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
  const papel = await navegador.newPage();
  const dados = await papel.evaluate(() => {
    const tela = Object.assign(document.createElement('canvas'), { width: 1500, height: 2000 });
    const d = tela.getContext('2d', { willReadFrequently: true });
    d.fillStyle = '#fbf7ea';
    d.fillRect(0, 0, 1500, 2000);
    d.strokeStyle = '#b9cbe0';
    for (let y = 330; y < 2000; y += 105) d.strokeRect(0, y, 1500, 1);
    d.fillStyle = '#23307a';
    d.font = '90px "Segoe Script"';
    d.fillText('Bolo da Lúcia', 160, 210);
    d.font = '56px "Segoe Script"';
    ['3 ovos', '2 xícaras de fubá', '1 xícara de açúcar', '½ xícara de óleo', '1 copo de leite', '', 'Bater tudo, juntar o', 'fermento e assar por', '40 minutos.'].forEach((l, i) => d.fillText(l, 160, 415 + i * 105));
    return tela.toDataURL('image/jpeg', 0.9).split(',')[1];
  });
  await papel.close();

  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  // O Compartilhar do Android, simulado.
  await celular.addInitScript(() => {
    window.recebidas = [];
    window.recusa = null;
    navigator.canShare = () => true;
    navigator.share = async ({ files }) => {
      if (window.recusa) throw new DOMException('simulado', window.recusa);
      window.recebidas = files;
    };
  });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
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
  const botao = (nome) => pagina.getByRole('button', { name: nome, exact: true });

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  const chips = pagina.getByRole('group', { name: 'Filtros' }).getByRole('button');
  await chips.first().waitFor();
  conferir(!(await chips.allInnerTexts()).some((t) => t.includes('Letra cursiva')), 'sem receita manuscrita, o filtro não aparece');

  const enviar = async (modo) => {
    await botao('Nova receita').tap();
    await pagina.getByRole('link', { name: 'Fotografar receita' }).tap();
    await pagina.getByLabel('Galeria').setInputFiles([{ name: 'caderno.jpg', mimeType: 'image/jpeg', buffer: Buffer.from(dados, 'base64') }]);
    await botao('Ler receita').tap();
    await pagina.getByText('Lendo 1 receita').waitFor();
    php('../scripts/leituras-de-teste.php', modo);
  };

  await enviar('cursiva-lida');
  await pagina.getByText('Bolo da Lúcia').first().click();
  await pagina.getByRole('heading', { name: 'Lida de uma foto' }).waitFor();
  conferir(await pagina.getByText('Letra cursiva', { exact: true }).isVisible() && await pagina.getByText('Pouco nítido: “½ xícara de óleo”').isVisible(), 'a lida chega com a marca e as dúvidas');
  await fotografar('1. Lida pela IA, para conferir');
  await botao('Ver a página').tap();
  await pagina.getByRole('dialog').locator('img').evaluate((img) => img.decode());
  await fotografar('2. Comparar com a foto');
  await pagina.getByRole('dialog').getByRole('button', { name: 'Conferi' }).tap();
  await pagina.getByText('Receita conferida.').waitFor();
  await botao('Ver a receita original').evaluate((b) => b.scrollIntoView({ block: 'center' }));
  conferir(await pagina.getByText('Lida de uma foto').count() === 0, 'depois do "Conferi", a foto original continua');
  await fotografar('3. Conferida: a foto continua');
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });

  await enviar('cursiva');
  await pagina.getByText('Receita da foto').first().click();

  await pagina.getByRole('link', { name: 'Completar rascunho' }).waitFor();
  conferir(await pagina.getByText('Letra cursiva', { exact: true }).isVisible(), 'o rascunho já vem com a marca');
  await fotografar('4. Acabaram as 10 do mês');

  await pagina.getByRole('link', { name: 'Completar rascunho' }).tap();
  const marca = pagina.getByLabel('Letra cursiva (guardar a foto original)');
  await marca.waitFor();
  conferir(await marca.isChecked(), 'o formulário já vem marcado');
  await marca.uncheck();
  conferir(await pagina.getByText('a foto original será apagada').isVisible(), 'desmarcar avisa que a foto some');
  await marca.check();
  await pagina.fill('#titulo', 'Torta da vovó');
  await marca.evaluate((m) => m.scrollIntoView({ block: 'center' }));
  await fotografar('5. Guardar só a foto');
  await botao('Salvar como receita').tap();

  await botao('Ver a receita original').waitFor();
  await pagina.evaluate(() => scrollTo(0, 0));
  await botao('Ver a receita original').tap();
  const imagem = pagina.getByRole('dialog').locator('img');
  await imagem.waitFor();
  conferir(await imagem.evaluate(async (img) => (await img.decode(), img.naturalWidth > 0)), 'a foto original abre');
  await pagina.evaluate(() => (window.recusa = 'NotAllowedError'));
  await botao('Compartilhar a foto').tap();
  await pagina.getByText('Toque de novo no botão').waitFor();
  await pagina.evaluate(() => (window.recusa = null));
  await botao('Compartilhar a foto').tap();
  await pagina.waitForFunction(() => window.recebidas.length === 1);
  const enviada = await pagina.evaluate(async () => ({ nome: window.recebidas[0].name, largura: (await createImageBitmap(window.recebidas[0])).width }));
  conferir(enviada.nome === 'torta-da-vovo.jpg' && enviada.largura > 1000, 'o Compartilhar recebe a foto inteira, com o nome da receita');
  conferir(await pagina.getByText('Toque de novo no botão').count() === 0, 'o aviso some depois de compartilhar');
  await botao('Aproximar a página 1').tap();
  await botao('Afastar a página 1').waitFor();
  await botao('Fechar').tap();

  await pagina.getByLabel('Voltar para as receitas').tap();
  await chips.first().waitFor();
  conferir((await chips.allInnerTexts()).at(-1).trim() === 'Letra cursiva', 'o filtro é o último à direita');
  await chips.last().tap();
  await pagina.waitForURL((u) => u.searchParams.get('cursiva') === '1');
  await pagina.waitForLoadState('networkidle');
  conferir((await pagina.locator('a:has(b) b').allInnerTexts()).join() === 'Torta da vovó,Bolo da Lúcia', 'o filtro mostra só as manuscritas');
  await pagina.goto(`${base}/admin/limites`, { waitUntil: 'networkidle' });
  conferir(await pagina.getByLabel('Letra cursiva por pessoa por mês').inputValue() === '10', 'a Administração mostra o limite de 10');
  await fotografar('6. Limite na Administração');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1600, height: 900 } });
  const img = (png) => `<img src="data:image/png;base64,${png.toString('base64')}" style="width:250px;display:block;border:1px solid #ccc;border-radius:12px">`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:repeat(3,auto);gap:20px;width:max-content">
    ${blocos.map(([t, par]) => `<div><div style="font:600 15px system-ui;text-align:center;margin-bottom:8px">${t}</div><div style="display:flex;gap:8px">${par.map(img).join('')}</div></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/128-ler-letra-cursiva.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
