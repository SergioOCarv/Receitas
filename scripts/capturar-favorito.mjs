// Favoritar (passo 35), claro e escuro: acende a estrela na receita, confere a lista (pelo botão
// da tela e pelo "voltar" do celular) e que a estrela desfaz quando o pedido falha.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-favorito.mjs   (grava docs/capturas/35-favorito.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const titulo = 'Sorvete de manga';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
const blocos = [];

try {
  for (const [tema, nome] of [['light', 'claro'], ['dark', 'escuro']]) {
    const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: tema });
    const pagina = await celular.newPage();
    const erros = [];
    pagina.on('pageerror', (erro) => erros.push(erro.message));
    const fotografar = async (rotulo) => {
      await pagina.waitForLoadState('networkidle');
      await pagina.evaluate(() => document.fonts?.ready);
      blocos.push([`${rotulo} (${nome})`, await pagina.screenshot()]);
    };
    const ir = (acao, caminho) => Promise.all([pagina.waitForURL((u) => caminho.test(u.pathname)), acao()]);
    const daReceita = /\/receitas\/\d+$/;
    const naLista = /\/receitas\/receitas$/;
    const linha = () => pagina.locator('a', { hasText: titulo });
    const tocar = async (rotulo) => {
      await Promise.all([pagina.waitForResponse((r) => r.url().endsWith('/favorito')), pagina.getByRole('button', { name: rotulo }).click()]);
      await pagina.waitForLoadState('networkidle');
    };

    await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await ir(() => linha().click(), daReceita);
    await tocar('Favoritar');
    await pagina.getByRole('button', { name: 'Tirar das favoritas' }).waitFor();
    await fotografar('Receita');

    await ir(() => pagina.getByLabel('Voltar para as receitas').click(), naLista);
    await linha().getByLabel('Favorita').waitFor();
    await fotografar('Lista');

    // O "voltar" do celular, depois de mexer na estrela.
    await ir(() => linha().click(), daReceita);
    await tocar('Tirar das favoritas');
    await ir(() => pagina.goBack(), naLista);
    await pagina.waitForTimeout(1000);
    console.log(`${nome}: estrela na lista depois do "voltar" do celular: ${await linha().getByLabel('Favorita').count() ? 'ainda acesa (velha)' : 'apagada (certo)'}`);

    if (erros.length) throw new Error(`Erros na página: ${erros.join(' | ')}`);

    // Pedido que falha: a estrela volta a ficar apagada. O pedido derrubado aqui de propósito
    // deixa um erro no console, por isso a conferência de erros vem antes.
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await ir(() => linha().click(), daReceita);
    await pagina.route('**/favorito', (rota) => rota.abort());
    await pagina.getByRole('button', { name: 'Favoritar' }).click();
    await pagina.waitForTimeout(1000);
    if (await pagina.getByRole('button', { name: 'Tirar das favoritas' }).count()) throw new Error('A estrela continuou acesa depois da falha.');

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
  const saida = resolve('docs/capturas/35-favorito.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
