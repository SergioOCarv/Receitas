// O botão laranja da receita (passo 65), com o Compartilhar do Android simulado: compartilhar, fechar, pedir outro
// toque e baixar.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-compartilhar-imagem.mjs   (grava docs/capturas/65-compartilhar-imagem.png)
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
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light', acceptDownloads: true });
  await celular.addInitScript(() => {
    window.recebidas = [];
    window.recusa = null; // nome do erro que o "Android" devolve
    navigator.canShare = () => window.recusa !== 'sem suporte';
    navigator.share = async ({ files }) => {
      if (window.recusa) throw new DOMException('simulado', window.recusa);
      window.recebidas = files;
    };
  });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const botao = pagina.getByRole('button', { name: 'Compartilhar como imagem' });
  const pronto = () => pagina.waitForFunction(() => document.querySelector('[aria-label="Compartilhar como imagem"]')?.getAttribute('aria-busy') === 'false');
  const tocar = async (recusa) => {
    await pagina.evaluate((r) => { window.recusa = r; window.recebidas = []; }, recusa);
    await botao.tap();
    await pronto();
  };
  const fotografar = async (rotulo) => {
    for (const tema of ['light', 'dark']) {
      await pagina.emulateMedia({ colorScheme: tema });
      await pagina.waitForTimeout(400);
      blocos.push([rotulo, await pagina.screenshot()]);
    }
    await pagina.emulateMedia({ colorScheme: 'light' });
  };
  const abrir = async (titulo) => {
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await pagina.locator('a', { hasText: titulo }).tap();
    await pagina.getByRole('heading', { name: titulo }).waitFor();
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await abrir('Frango assado com batatas');
  await tocar(null);
  await pagina.waitForFunction(() => window.recebidas.length > 0);
  const { nome, url } = await pagina.evaluate(async () => {
    const [arquivo] = window.recebidas;
    return { nome: arquivo.name, url: await new Promise((p) => { const r = new FileReader(); r.onload = () => p(r.result); r.readAsDataURL(arquivo); }) };
  });
  conferir(nome === 'frango-assado-com-batatas.jpg', 'o Compartilhar recebe a imagem');
  const compartilhada = Buffer.from(url.split(',')[1], 'base64');

  await tocar('AbortError');
  conferir(await pagina.getByText(/imagem está pronta|baixada|Não consegui/).count() === 0, 'fechar o Compartilhar não mostra aviso');

  await tocar('NotAllowedError');
  conferir(await pagina.getByText('A imagem está pronta. Toque de novo').isVisible(), 'toque vencido pede outro');
  await fotografar('Quando precisa de outro toque');
  await tocar(null);
  conferir(await pagina.evaluate(() => window.recebidas.length) === 1 && await pagina.getByText('A imagem está pronta.').count() === 0, 'o segundo toque compartilha, e o aviso some');

  const baixando = pagina.waitForEvent('download');
  await tocar('sem suporte');
  conferir((await baixando).suggestedFilename() === 'frango-assado-com-batatas.jpg', 'sem suporte, baixa a imagem');
  await fotografar('Quando o celular não compartilha');

  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1700, height: 800 } });
  const img = (png, tipo = 'png') => `<img src="data:image/${tipo};base64,${png.toString('base64')}" style="height:570px;display:block">`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:16px;display:flex;gap:14px;width:max-content;font:600 14px system-ui">
    <div><p>A imagem compartilhada</p>${img(compartilhada, 'jpeg')}</div>${blocos.map(([t, png]) => `<div><p>${t}</p>${img(png)}</div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/65-compartilhar-imagem.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
