// Ajustes do teste no celular, claro e escuro: ícones de porções e tempo na receita, botões
// "Tirar foto" (câmera) e "Galeria" no formulário e "Remover foto" no formulário e em Minha conta.
// A câmera de verdade só se confere no celular: aqui vale o atributo capture do campo.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar
// Uso:   node scripts/capturar-ajustes.mjs   (grava docs/capturas/37-ajustes.png)
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';

const base = 'http://localhost:8085/receitas';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
const blocos = [];
const exigir = (certo, mensagem) => {
  if (!certo) throw new Error(mensagem);
};

// Uma foto qualquer, feita na hora (um prato desenhado).
async function fotoDeAmostra() {
  const pagina = await navegador.newPage();
  const dados = await pagina.evaluate(() => {
    const tela = Object.assign(document.createElement('canvas'), { width: 800, height: 600 });
    const p = tela.getContext('2d', { willReadFrequently: true });
    p.fillStyle = '#e9a23b';
    p.fillRect(0, 0, 800, 600);
    for (const [raio, cor] of [[230, '#ffffff'], [190, '#f6d27a']]) {
      p.fillStyle = cor;
      p.beginPath();
      p.arc(400, 300, raio, 0, 2 * Math.PI);
      p.fill();
    }
    return tela.toDataURL('image/jpeg').split(',')[1];
  });
  await pagina.close();
  return { name: 'amostra.jpg', mimeType: 'image/jpeg', buffer: Buffer.from(dados, 'base64') };
}

try {
  const foto = await fotoDeAmostra();

  for (const [tema, nome] of [['light', 'claro'], ['dark', 'escuro']]) {
    const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR', colorScheme: tema });
    const pagina = await celular.newPage();
    pagina.setDefaultTimeout(10000);
    const erros = [];
    pagina.on('pageerror', (erro) => erros.push(erro.message));
    const fotografar = async (rotulo) => {
      await pagina.waitForLoadState('networkidle');
      await pagina.evaluate(() => document.fonts?.ready);
      blocos.push([`${rotulo} (${nome})`, await pagina.screenshot()]);
    };
    const ir = (acao, caminho) => Promise.all([pagina.waitForURL((u) => caminho.test(u.pathname)), acao()]);
    const daReceita = /\/receitas\/\d+$/;
    const salvar = async () => {
      await ir(() => pagina.getByRole('button', { name: 'Salvar como receita' }).click(), daReceita);
      await pagina.getByText('Alterações salvas.').waitFor();
    };
    const editar = async () => {
      await pagina.getByLabel('Mais opções').click();
      await ir(() => pagina.getByRole('menuitem', { name: 'Editar' }).click(), /\/editar$/);
    };
    const botoesDaFoto = async () => {
      const camera = pagina.getByLabel('Tirar foto');
      const galeria = pagina.getByLabel('Galeria');
      exigir((await camera.getAttribute('capture')) === 'environment', '"Tirar foto" não abre a câmera de trás.');
      exigir((await galeria.getAttribute('capture')) === null, '"Galeria" não pode abrir a câmera.');
      return { camera, galeria };
    };
    const remover = () => pagina.getByRole('button', { name: 'Remover foto' });

    await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
    await pagina.fill('#email', 'teste@bombocado.local');
    await pagina.fill('#password', 'senha-de-teste-123');
    await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await ir(() => pagina.locator('a', { hasText: 'Sorvete de manga' }).click(), daReceita);
    for (const rotulo of ['Porções', 'Tempo']) {
      await pagina.getByRole('img', { name: rotulo }).waitFor();
    }
    exigir(!(await pagina.getByText('4 porções · 40 min').count()), 'Porções e tempo continuam juntos.');
    await fotografar('Receita');

    // Sem foto: os dois botões. A foto da câmera dá para remover antes de salvar.
    await editar();
    let botoes = await botoesDaFoto();
    await fotografar('Sem foto');
    await botoes.camera.setInputFiles(foto);
    await pagina.getByAltText('Prévia da foto').waitFor();
    await remover().click();
    botoes = await botoesDaFoto();
    await botoes.galeria.setInputFiles(foto);
    await salvar();
    await pagina.locator('article img').waitFor();

    // Com foto: trocar pelos mesmos botões, ou remover.
    await editar();
    await botoesDaFoto();
    await pagina.getByAltText('Foto atual').waitFor();
    await remover().scrollIntoViewIfNeeded();
    await fotografar('Com foto');
    await remover().click();
    await salvar();
    exigir(!(await pagina.locator('article img').count()), 'A foto continuou depois de "Remover foto".');

    // Minha conta: pôr uma foto de perfil e remover.
    await pagina.goto(`${base}/conta`, { waitUntil: 'networkidle' });
    await pagina.locator('input[type="file"]').setInputFiles(foto);
    await remover().waitFor();
    await fotografar('Minha conta');
    await remover().click();
    await pagina.getByText('Pôr uma foto').waitFor();

    exigir(!erros.length, `Erros na página: ${erros.join(' | ')}`);
    await celular.close();
  }

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1400, height: 500 } });
  const bloco = ([rotulo, png]) => `<div style="display:flex;flex-direction:column;align-items:center;gap:8px">
    <div style="font:600 14px system-ui">${rotulo}</div>
    <img src="data:image/png;base64,${png.toString('base64')}" style="width:300px;display:block;border:1px solid #ccc;border-radius:12px"></div>`;
  await montagem.setContent(`<body style="margin:0;background:#e5e5e5">
    <div id="montagem" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:repeat(4,300px);gap:16px;width:max-content">${blocos.map(bloco).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  const saida = resolve('docs/capturas/37-ajustes.png');
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
