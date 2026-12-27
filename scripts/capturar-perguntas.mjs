// Perguntas frequentes (passo 73a): abrir, trocar, fechar tocando fora e o botão "Indicar alguém". Claro e escuro.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
// Uso:   node scripts/capturar-perguntas.mjs   (grava docs/capturas/73a-perguntas.png)
// Depois: usuario-teste.php apagar
import { chromium } from 'playwright-core';
import { mkdirSync } from 'node:fs';

const base = 'http://localhost:8085/receitas';
const blocos = [];
const conferir = (certo, oque) => {
  if (!certo) throw new Error(`Falhou: ${oque}`);
  console.log(`ok: ${oque}`);
};
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: 'light' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  const fotografar = async (rotulo, tema = 'light') => {
    await pagina.emulateMedia({ colorScheme: tema });
    await pagina.evaluate(() => document.fonts?.ready);
    await pagina.waitForTimeout(400);
    conferir(await pagina.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `"${rotulo}" cabe na largura`);
    blocos.push([rotulo, await pagina.screenshot()]);
  };
  const abertas = () => pagina.locator('button[aria-expanded="true"]').allInnerTexts();
  const pergunta = (texto) => pagina.getByRole('button', { name: texto });

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
  await pagina.getByRole('link', { name: 'Perguntas frequentes' }).scrollIntoViewIfNeeded();
  await fotografar('Minha conta');
  await pagina.getByRole('link', { name: 'Perguntas frequentes' }).tap();
  await pergunta('Funciona no iPhone?').waitFor();
  conferir((await pagina.locator('[data-pergunta]').count()) === 16 && !(await abertas()).length, '16 perguntas, todas fechadas');
  await fotografar('Só as perguntas');

  await pergunta('Como adiciono uma receita').tap();
  conferir(await pagina.getByText('Abra a receita, toque em Compartilhar').isVisible(), 'tocar abre a resposta');
  await fotografar('Uma resposta aberta');
  await pergunta('Como crio um livro').tap();
  conferir((await abertas()).join() === 'Como crio um livro para a família?', 'tocar em outra fecha a anterior');
  await fotografar('Outra pergunta (escuro)', 'dark');
  await pagina.getByText('Toque na sua foto, no alto da lista, e em "Meus livros"').tap();
  conferir((await abertas()).length === 1, 'tocar na própria resposta não fecha');
  await pagina.evaluate(() => scrollTo(0, 0));
  await pagina.getByRole('heading', { level: 1 }).tap();
  conferir((await abertas()).length === 0, 'tocar fora fecha tudo');

  // A resposta comprida de cima fecha, e a pergunta tocada continua à vista.
  await pergunta('Por que minha receita').tap();
  await pergunta('Como encontro uma receita').tap();
  await pagina.waitForTimeout(300);
  conferir(await pergunta('Como encontro uma receita').evaluate((b) => { const r = b.getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight; }), 'a pergunta tocada fica na tela');

  await pergunta('Não vou usar mais').tap();
  await pagina.waitForTimeout(300);
  conferir(await pagina.getByText('As receitas que você pôs nos livros').evaluate((p) => p.getBoundingClientRect().bottom <= innerHeight), 'a última resposta aparece inteira');
  await pergunta('Como posso convidar alguém').tap();
  await fotografar('Com o botão (escuro)', 'dark');
  await pagina.getByRole('link', { name: 'Indicar alguém' }).tap();
  await pagina.getByRole('button', { name: 'Enviar indicação' }).waitFor();
  conferir(true, 'o botão leva ao "Indicar alguém"');
  conferir(!erros.length, `sem erros na tela ${erros.join()}`);

  const folha = await navegador.newPage({ viewport: { width: blocos.length * 384 + 24, height: 850 } });
  await folha.setContent(`<body style="margin:0;background:#e5e5e5;font:15px Segoe UI;display:flex;gap:24px;padding:24px">${blocos
    .map(([r, i]) => `<div style="text-align:center"><p style="margin:0 0 10px">${r}</p><img width="360" style="border-radius:12px" src="data:image/png;base64,${i.toString('base64')}"></div>`).join('')}`);
  mkdirSync('docs/capturas', { recursive: true });
  await folha.locator('body').screenshot({ path: 'docs/capturas/73a-perguntas.png' });
} finally {
  await navegador.close();
}
