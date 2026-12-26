// Receita lida de uma foto (passo 56b): o aviso, a página junto dos ingredientes e "Conferi", claro e escuro.
// A leitura é simulada pelo leituras-de-teste.php (sem IA).
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
// Uso:   node scripts/capturar-conferir.mjs   (no Git Bash; grava docs/capturas/56b-conferir.png)
// Depois: receitas-de-teste.php apagar e usuario-teste.php apagar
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
  const fotos = [];
  for (const n of [1, 2]) {
    const dados = await papel.evaluate((n) => {
      const tela = Object.assign(document.createElement('canvas'), { width: 1500, height: 2000 });
      const d = tela.getContext('2d', { willReadFrequently: true });
      const escrever = (cor, fonte, y, linhas) => ((d.fillStyle = cor), (d.font = fonte), linhas.forEach((l, i) => d.fillText(l, 140, y + i * 105)));
      d.fillStyle = '#f6f1e4';
      d.fillRect(0, 0, 1500, 2000);
      escrever('#c8512a', 'bold 105px Georgia', 240, [n === 1 ? 'Bolo de fu' : 'Continuação']);
      escrever('#222', '60px Georgia', 425, ['3 ovos', '2 xícaras de fubá', '1 xícara de açúcar', '½ xícara de óleo', '1 copo de leite']);
      escrever('#222', '60px Georgia', 1100, ['Bata tudo no liquidificador, junte o', 'fermento e asse em forno médio', 'por 40 minutos.']);
      return tela.toDataURL('image/jpeg', 0.9).split(',')[1];
    }, n);
    fotos.push({ name: `IMG_${n}.jpg`, mimeType: 'image/jpeg', buffer: Buffer.from(dados, 'base64') });
  }
  await papel.close();

  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(20000);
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

  await botao('Nova receita').tap();
  await pagina.getByRole('link', { name: 'Fotografar receita' }).tap();
  await pagina.getByLabel('Galeria').setInputFiles(fotos);
  await botao('Ver a página 2').waitFor();
  await botao('Ler receita').tap();
  await pagina.getByText('Lendo 1 receita').waitFor();
  php('../scripts/leituras-de-teste.php', 'terminar');
  await pagina.getByText('Bolo de fubá').first().click();

  await pagina.getByRole('heading', { name: 'Lida de uma foto' }).waitFor();
  conferir(await pagina.getByText('Pouco nítido: “½ xícara de óleo”').isVisible(), 'o aviso diz o que ficou em dúvida');
  await pagina.getByRole('heading', { name: 'Lida de uma foto' }).evaluate((h) => h.scrollIntoView({ block: 'center' }));
  await fotografar('Aviso na receita');

  await botao('Ver a página').tap();
  const folha = pagina.getByRole('dialog');
  const imagens = folha.locator('img');
  await imagens.first().waitFor();
  conferir((await imagens.evaluateAll((l) => Promise.all(l.map(async (img) => (await img.decode(), img.naturalWidth))))).every((l) => l > 0), 'as duas páginas carregam');
  conferir(await folha.getByText('½ xícara de óleo').isVisible(), 'os ingredientes aparecem junto da página');
  await fotografar('Página e ingredientes');
  await botao('Aproximar a página 1').tap();
  await botao('Afastar a página 1').waitFor();
  await fotografar('Página aproximada');
  await botao('Afastar a página 1').tap();
  await imagens.nth(1).evaluate((img) => img.scrollIntoView({ inline: 'center' }));
  await folha.getByText('Página 2 de 2').waitFor();
  conferir(true, 'deslizar troca de página');
  await botao('Fechar').tap();
  await folha.waitFor({ state: 'hidden' });
  await botao('Ver a página').tap();
  await folha.getByText('Página 1 de 2').waitFor();

  await folha.getByRole('button', { name: 'Conferi' }).tap();
  await folha.waitFor({ state: 'hidden' });
  await pagina.getByText('Receita conferida.').waitFor();
  conferir(await pagina.getByText('Lida de uma foto').count() === 0 && await botao('Ver a página').count() === 0, '"Conferi" fecha a página e tira o aviso');
  conferir(await pagina.evaluate(() => getComputedStyle(document.body).pointerEvents) !== 'none', 'a tela continua respondendo ao toque');
  await fotografar('Depois do "Conferi"');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1600, height: 900 } });
  const img = (png) => `<img src="data:image/png;base64,${png.toString('base64')}" style="width:270px;display:block;border:1px solid #ccc;border-radius:12px">`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:auto auto;gap:20px;width:max-content">
    ${blocos.map(([t, par]) => `<div><div style="font:600 14px system-ui;text-align:center;margin-bottom:8px">${t}</div><div style="display:flex;gap:8px">${par.map(img).join('')}</div></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/56b-conferir.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
