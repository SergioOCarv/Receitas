// Tela sempre ligada (passo 36): com um wakeLock falso na página, confere que a trava é pedida ao
// abrir a receita, de novo ao voltar para o app e solta ao sair; e que a falta de suporte ou a
// recusa do celular não viram erro. Não dá para ver "a tela não apagou" sem o aparelho (passo 37).
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/conferir-tela-ligada.mjs
import { chromium } from 'playwright-core';

const base = 'http://localhost:8085/receitas';
const titulo = 'Sorvete de manga';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
let falhas = 0;

const conferir = (nome, certo) => {
  console.log(`${certo ? 'ok    ' : 'FALHOU'} ${nome}`);
  if (!certo) falhas++;
};

// Cada pedido fica em window.__travas. modo: 'normal', 'recusa', 'lento' ou 'sem-suporte'.
function fingirWakeLock(modo) {
  window.__travas = [];
  const falso = {
    request: async (tipo) => {
      const trava = new EventTarget();
      trava.tipo = tipo;
      trava.released = false;
      trava.release = async () => {
        if (trava.released) return;
        trava.released = true;
        trava.dispatchEvent(new Event('release'));
      };
      window.__travas.push(trava);
      if (modo === 'recusa') throw new DOMException('economia de bateria', 'NotAllowedError');
      if (modo === 'lento') await new Promise((pronto) => (window.__liberar = pronto));
      return trava;
    },
  };
  Object.defineProperty(navigator, 'wakeLock', { configurable: true, value: modo === 'sem-suporte' ? undefined : falso });
  if (modo === 'sem-suporte') delete Navigator.prototype.wakeLock;
}

// Como o Android faz ao trocar de app: esconde a página e solta a trava.
const esconder = (pagina) =>
  pagina.evaluate(async () => {
    Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'hidden' });
    for (const trava of window.__travas) await trava.release();
    document.dispatchEvent(new Event('visibilitychange'));
  });
const mostrar = (pagina) =>
  pagina.evaluate(() => {
    Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'visible' });
    document.dispatchEvent(new Event('visibilitychange'));
  });

const pedidas = (pagina) => pagina.evaluate(() => window.__travas.length);
const presas = (pagina) => pagina.evaluate(() => window.__travas.filter((t) => !t.released).length);

async function abrirReceita(modo) {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  await celular.addInitScript(fingirWakeLock, modo);
  const pagina = await celular.newPage();
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  pagina.on('console', (m) => m.type() === 'error' && erros.push(m.text()));

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  conferir(`${modo}: a lista não prende a tela`, (await pedidas(pagina)) === 0);

  await Promise.all([pagina.waitForURL((u) => /\/receitas\/\d+$/.test(u.pathname)), pagina.locator('a', { hasText: titulo }).click()]);
  await pagina.waitForLoadState('networkidle');

  const sair = async () => {
    await Promise.all([pagina.waitForURL((u) => /\/receitas\/receitas$/.test(u.pathname)), pagina.getByLabel('Voltar para as receitas').click()]);
    await pagina.waitForLoadState('networkidle');
  };
  return { celular, pagina, erros, sair };
}

try {
  {
    const { celular, pagina, erros, sair } = await abrirReceita('normal');
    conferir('abrir a receita pede a trava da tela', (await pagina.evaluate(() => window.__travas.map((t) => t.tipo).join())) === 'screen');

    await esconder(pagina);
    conferir('escondido, não pede outra', (await pedidas(pagina)) === 1);
    await mostrar(pagina);
    await pagina.waitForTimeout(300);
    conferir('ao voltar para o app, pede de novo', (await pedidas(pagina)) === 2 && (await presas(pagina)) === 1);

    await mostrar(pagina);
    await pagina.waitForTimeout(300);
    conferir('com a trava presa, não pede em dobro', (await pedidas(pagina)) === 2);

    await sair();
    conferir('sair da receita solta a trava', (await presas(pagina)) === 0);
    await mostrar(pagina);
    await pagina.waitForTimeout(300);
    conferir('fora da receita, voltar ao app não pede nada', (await pedidas(pagina)) === 2);
    conferir('sem erros na página', erros.length === 0);
    await celular.close();
  }

  {
    const { celular, pagina, sair } = await abrirReceita('lento');
    await sair();
    await pagina.evaluate(() => window.__liberar?.());
    await pagina.waitForTimeout(300);
    conferir('trava que chega depois de sair é solta na hora', (await pedidas(pagina)) === 1 && (await presas(pagina)) === 0);
    await celular.close();
  }

  for (const modo of ['recusa', 'sem-suporte']) {
    const { celular, pagina, erros, sair } = await abrirReceita(modo);
    await mostrar(pagina);
    await pagina.waitForTimeout(300);
    await sair();
    conferir(`${modo}: sem erro na página`, erros.length === 0);
    await celular.close();
  }
} finally {
  await navegador.close();
}

console.log(falhas ? `${falhas} conferência(s) falharam.` : 'Tudo certo.');
process.exitCode = falhas ? 1 : 0;
