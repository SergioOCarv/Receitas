// Busca (passo 39), claro e escuro: acha sem digitar o acento, continua filtrada ao voltar da
// receita, não puxa de volta quem toca numa receita logo depois de digitar, e a tela sem resultado.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-busca.mjs   (grava docs/capturas/39-busca.png)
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
    const fotografar = async (rotulo) => {
      await pagina.waitForLoadState('networkidle');
      await pagina.evaluate(() => document.fonts?.ready);
      blocos.push([`${rotulo} (${nome})`, await pagina.screenshot()]);
    };
    const campo = pagina.getByRole('searchbox');
    const linhas = pagina.locator('a:has(b)');
    const buscar = async (texto) => {
      await campo.fill('');
      await campo.pressSequentially(texto, { delay: 60 });
      await pagina.waitForURL((u) => u.searchParams.get('busca') === texto);
      await pagina.waitForLoadState('networkidle');
    };

    await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    const todas = await linhas.count();

    await buscar('acucar');
    conferir(await linhas.count() === 1 && await linhas.first().innerText().then((t) => t.includes('Pudim')), `${nome}: "acucar" acha só o pudim com açúcar`);
    await fotografar('Sem acento');

    await linhas.first().click();
    await pagina.waitForURL(/\/receitas\/\d+$/);
    await pagina.getByLabel('Voltar para as receitas').waitFor();
    await pagina.goBack();
    await campo.waitFor();
    await pagina.waitForLoadState('networkidle');
    conferir(await campo.inputValue() === 'acucar' && await linhas.count() === 1, `${nome}: o "voltar" do celular mantém a busca`);

    await linhas.first().click();
    await pagina.waitForURL(/\/receitas\/\d+$/);
    await pagina.getByLabel('Voltar para as receitas').click();
    await campo.waitFor();
    await pagina.waitForLoadState('networkidle');
    conferir(await campo.inputValue() === 'acucar' && await linhas.count() === 1, `${nome}: a seta de voltar da receita mantém a busca`);

    await campo.fill('');
    await pagina.waitForURL((u) => !u.searchParams.has('busca'));
    await pagina.waitForLoadState('networkidle');
    conferir(await linhas.count() === todas, `${nome}: apagar o texto traz a lista inteira`);

    await campo.pressSequentially('pao', { delay: 30 });
    await linhas.first().click(); // antes dos 300 ms
    await pagina.waitForURL(/\/receitas\/\d+$/);
    await pagina.waitForTimeout(1200);
    conferir(/\/receitas\/\d+$/.test(new URL(pagina.url()).pathname), `${nome}: tocar numa receita logo depois de digitar não volta para a lista`);

    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await buscar('lasanha');
    await pagina.getByRole('heading', { name: 'Nenhuma receita encontrada' }).waitFor();
    await fotografar('Sem resultado');
    await pagina.getByRole('button', { name: 'Limpar busca' }).last().click();
    await pagina.waitForURL((u) => !u.searchParams.has('busca'));
    await pagina.waitForLoadState('networkidle');
    conferir(await linhas.count() === todas && await campo.inputValue() === '', `${nome}: "Limpar busca" volta à lista inteira`);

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
  const saida = resolve('docs/capturas/39-busca.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
