// O "voltar" do celular traz a lista atualizada (C-115): estrela, "Ver mais", posição da tela, filtro e sem internet.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar muitas
// Uso:   node scripts/conferir-voltar.mjs   (sai com 1 se algo falhar)
import { chromium } from 'playwright-core';

const base = 'http://localhost:8085/receitas';
let falhas = 0;
const conferir = (certo, oque) => {
  console.log(`${certo ? 'ok   ' : 'FALHA'} ${oque}`);
  if (!certo) falhas++;
};
const navegador = await chromium.launch({ channel: 'msedge', headless: true });

try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  const erros = [];
  pagina.on('pageerror', (erro) => erros.push(erro.message));
  let pedidos = [];
  pagina.on('request', (r) => ['xhr', 'fetch', 'document'].includes(r.resourceType()) && pedidos.push(`${r.method()} ${r.resourceType()} ${r.url().slice(base.length)} ${r.headers()['x-inertia-partial-data'] ?? ''}`));
  const daReceita = (u) => /\/receitas\/\d+$/.test(u.pathname);
  const naLista = (u) => /\/receitas\/receitas$/.test(u.pathname);
  const linha = (titulo) => pagina.locator('a', { hasText: titulo });
  const abrir = async (titulo) => {
    await Promise.all([pagina.waitForURL(daReceita), linha(titulo).click()]);
    await pagina.getByRole('heading', { name: titulo }).waitFor();
  };
  const voltar = async () => {
    pedidos = [];
    await Promise.all([pagina.waitForURL(naLista), pagina.goBack()]);
    await linha('Receita antiga 01').waitFor();
  };
  const acesa = async (titulo) => {
    if (!(await linha(titulo).count())) return -1; // não está na lista
    return linha(titulo).getByLabel('Favorita').count();
  };
  /** Espera até 5 s pela situação. */
  const ate = async (condicao) => {
    for (let n = 0; n < 50; n++) {
      if (await condicao()) return true;
      await pagina.waitForTimeout(100);
    }
    return false;
  };
  const estrela = () => pagina.getByRole('button', { name: /Favoritar|Tirar das favoritas/ });
  const trocarEstrela = async () => {
    // O envio responde com um redirecionamento: espera também a receita que vem depois dele.
    await Promise.all([pagina.waitForResponse((r) => r.request().method() === 'GET' && daReceita(new URL(r.url()))), estrela().click()]);
    await pagina.waitForTimeout(300);
  };

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });

  for (let vez = 1; vez <= 4; vez++) {
    const antes = await acesa('Sorvete de manga');
    await abrir('Sorvete de manga');
    await trocarEstrela();
    await voltar();
    const certa = await ate(async () => (await acesa('Sorvete de manga')) === 1 - antes);
    conferir(certa, `estrela ${antes ? 'apagada' : 'acesa'} na lista depois do voltar (vez ${vez})${certa ? '' : `; pedidos: ${pedidos.join(' | ') || 'nenhum'}`}`);
    // Cada vez parte de uma lista certa, mesmo que esta tenha falhado.
    if (!certa) await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  }

  // Tocar na estrela e voltar na hora, com a rede lenta.
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  const antes = await acesa('Sorvete de manga');
  await abrir('Sorvete de manga');
  await pagina.route('**/favorito', async (rota) => {
    await new Promise((ok) => setTimeout(ok, 1000));
    await rota.continue().catch(() => {});
  });
  await estrela().click();
  await voltar();
  await pagina.waitForTimeout(2500);
  conferir(naLista(new URL(pagina.url())) && (await linha('Receita antiga 01').count()) === 1, 'voltar logo depois da estrela fica na lista');
  const chegou = await ate(async () => (await acesa('Sorvete de manga')) === 1 - antes);
  conferir(chegou, `e a estrela chega à lista${chegou ? '' : `; pedidos: ${pedidos.join(' | ')}`}`);
  await pagina.unroute('**/favorito');
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });

  // Com "Ver mais": a última receita está na segunda página.
  const titulo = 'Receita antiga 44';
  const linhas = () => pagina.locator('a', { hasText: 'Receita antiga' }).count();
  await pagina.getByRole('button', { name: 'Ver mais' }).click();
  await linha(titulo).waitFor();
  await abrir(titulo);
  await trocarEstrela();
  const altura = () => pagina.evaluate(() => scrollY);
  await voltar();
  const y = await altura();
  conferir(await ate(async () => (await acesa(titulo)) === 1), 'a estrela da segunda página também se atualiza');
  await pagina.waitForTimeout(500);
  conferir((await linhas()) === 45 && (await linha('Sorvete de manga').count()) === 1, `as 45 continuam na tela, sem repetir (${await linhas()})`);
  conferir(y > 500 && Math.abs((await altura()) - y) < 5, `a tela fica no mesmo lugar (${Math.round(y)} e ${Math.round(await altura())})`);
  conferir(!(await pagina.getByRole('button', { name: 'Ver mais' }).count()), 'o "Ver mais" não volta');

  // Filtrar antes de a resposta chegar: vale o filtro.
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await abrir('Pudim de maçã');
  await pagina.route('**/receitas/receitas*', async (rota) => {
    if (rota.request().headers()['x-lista-inteira']) await new Promise((ok) => setTimeout(ok, 1500));
    await rota.continue().catch(() => {});
  });
  await voltar();
  await pagina.getByRole('button', { name: /Favoritas/ }).click();
  await pagina.waitForURL((u) => u.searchParams.has('favoritas'));
  await pagina.waitForTimeout(2200);
  conferir((await linha('Pudim de maçã').count()) === 0 && new URL(pagina.url()).searchParams.has('favoritas'), 'a resposta atrasada não desfaz o filtro');
  await pagina.unroute('**/receitas/receitas*');

  // Sem internet: a lista que estava na tela volta, sem recado de erro.
  await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
  await abrir('Pudim de maçã');
  await celular.setOffline(true);
  await voltar();
  await pagina.waitForTimeout(800);
  conferir((await linhas()) > 0 && !pedidos.some((p) => p.includes('receitas,')), 'sem internet, a lista volta sem perguntar ao servidor');
  await celular.setOffline(false);

  conferir(!erros.length, `sem erros na página ${erros.join(' | ')}`);
  await pagina.close();
  await celular.close();
} finally {
  await navegador.close();
}
process.exitCode = falhas ? 1 : 0;
