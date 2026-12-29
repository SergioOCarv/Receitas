// As telas do README (C-121): lista, receita clara, receita escura e a imagem de compartilhar.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar readme
// Uso:   node scripts/capturar-readme.mjs   (grava docs/telas/bom-bocado.png, que é público: só dados de exemplo)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  await celular.addInitScript(() => {
    window.recebidas = [];
    navigator.canShare = () => true;
    navigator.share = async ({ files }) => { window.recebidas = files; };
  });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(60000); // o Docker de testes é compartilhado e pode estar ocupado
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const fotografar = async (tema) => {
    await pagina.emulateMedia({ colorScheme: tema });
    await pagina.evaluate(() => document.fonts?.ready);
    await pagina.evaluate(() => Promise.all([...document.images].map((i) => i.decode().catch(() => {}))));
    await pagina.waitForTimeout(500);
    return pagina.screenshot();
  };
  const abrir = async (titulo) => {
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await pagina.locator('a', { hasText: titulo }).tap();
    await pagina.getByRole('heading', { name: titulo }).waitFor();
    await pagina.waitForLoadState('networkidle');
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  const lista = await fotografar('light');
  await abrir('Sorvete de limão');
  const clara = await fotografar('light');
  await pagina.getByRole('button', { name: 'Compartilhar como imagem' }).tap();
  await pagina.waitForFunction(() => window.recebidas.length > 0);
  const imagem = await pagina.evaluate(() => new Promise((pronto) => {
    const leitor = new FileReader();
    leitor.onload = () => pronto(leitor.result);
    leitor.readAsDataURL(window.recebidas[0]);
  }));
  await abrir('Farofa salgada');
  const escura = await fotografar('dark');
  if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);
  await celular.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1500, height: 760 } });
  const png = (tela) => `data:image/png;base64,${tela.toString('base64')}`;
  const bloco = ([rotulo, src]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:10px">
    <img src="${src}" style="height:640px;display:block;border-radius:18px;box-shadow:0 2px 10px #0003"><div>${rotulo}</div></div>`;
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#e9e9ec;color:#333;padding:24px;display:flex;gap:22px;width:max-content;font:600 15px system-ui">
    ${[['Lista', png(lista)], ['Receita', png(clara)], ['Tema escuro', png(escura)], ['Imagem para compartilhar', imagem]].map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/telas'), { recursive: true });
  const saida = resolve('docs/telas/bom-bocado.png');
  writeFileSync(saida, await montagem.locator('#m').screenshot());
  await montagem.close();
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
