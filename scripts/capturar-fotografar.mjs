// "Fotografar receita" (passo 56a): os botões do "+", a tela com 0, 1 e 4 fotos, a página em tela cheia e
// a volta para a lista. Confere também a redução no celular, o limite de 4, a falta de internet e o livro.
//
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
//        scripts/dc.sh php ../scripts/receitas-de-teste.php criar livros
// Uso:   node scripts/capturar-fotografar.mjs [--saida docs/capturas/56a-fotografar.png]
// Depois: scripts/dc.sh php ../scripts/receitas-de-teste.php apagar e usuario-teste.php apagar
import { chromium } from 'playwright-core';
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';

const i = process.argv.indexOf('--saida');
const saida = resolve(i > 0 ? process.argv[i + 1] : 'docs/capturas/56a-fotografar.png');
const base = 'http://localhost:8085/receitas';
const conferir = (certo, oque) => {
  if (!certo) throw new Error('Falhou: ' + oque);
  console.log('ok: ' + oque);
};

const navegador = await chromium.launch({ channel: 'msedge', headless: true });
try {
  // Página de revista inventada, do tamanho de uma foto de câmera (3000 x 4000).
  // Num canvas: a captura de tela falha nesse tamanho.
  const papel = await navegador.newPage();
  const fotos = [];
  for (const n of [1, 2, 3, 4, 5]) {
    const dados = await papel.evaluate((n) => {
      const tela = Object.assign(document.createElement('canvas'), { width: 3000, height: 4000 });
      const d = tela.getContext('2d', { willReadFrequently: true });
      const escrever = (cor, fonte, y, linhas) => ((d.fillStyle = cor), (d.font = fonte), linhas.forEach((l, i) => d.fillText(l, 280, y + i * 210)));
      d.fillStyle = '#f6f1e4';
      d.fillRect(0, 0, 3000, 4000);
      escrever('#c8512a', 'bold 210px Georgia', 480, [`Bolo de fubá, pág. ${n}`]);
      escrever('#222', '120px Georgia', 850, ['3 ovos', '2 xícaras de fubá', '1 xícara de açúcar', '½ xícara de óleo', '1 copo de leite']);
      escrever('#222', '120px Georgia', 2200, ['Bata tudo no liquidificador, junte o', 'fermento e asse em forno médio', 'por 40 minutos.']);
      return tela.toDataURL('image/jpeg', 0.9).split(',')[1];
    }, n);
    fotos.push({ name: `IMG_${n}.jpg`, mimeType: 'image/jpeg', buffer: Buffer.from(dados, 'base64') });
  }
  await papel.close();

  const celular = await navegador.newContext({ viewport: { width: 360, height: 760 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  const pagina = await celular.newPage();
  const telas = [];
  const fotografar = async (nome) => {
    await pagina.evaluate(() => document.fonts?.ready);
    await pagina.waitForTimeout(400); // fim das animações
    telas.push([nome, await pagina.screenshot()]);
  };
  const botao = (nome) => pagina.getByRole('button', { name: nome, exact: true });
  const previas = pagina.locator('ol img');

  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  await botao('Nova receita').tap();
  await pagina.getByRole('link', { name: 'Fotografar receita' }).waitFor();
  await fotografar('Ao tocar no "+"');
  await pagina.emulateMedia({ colorScheme: 'dark' });
  await fotografar('"+" no escuro');
  await pagina.emulateMedia({ colorScheme: 'light' });

  await pagina.getByRole('link', { name: 'Fotografar receita' }).tap();
  await botao('Ler receita').waitFor();
  conferir(await botao('Ler receita').isDisabled(), 'sem foto, o botão fica desativado');
  await fotografar('Sem fotos');

  await pagina.getByLabel('Tirar foto').setInputFiles(fotos[0]);
  await previas.first().waitFor();
  const tamanho = await previas.first().evaluate(async (img) => (await img.decode(), [img.naturalWidth, img.naturalHeight]));
  conferir(tamanho.join() === '1500,2000', `a foto de 3000x4000 foi reduzida no celular (${tamanho})`);
  await fotografar('Com 1 foto');

  await pagina.getByLabel('Galeria').setInputFiles(fotos.slice(1));
  await botao('Ver a página 4').waitFor();
  conferir((await previas.count()) === 4, 'de 1 + 4 fotos, ficam 4');
  await pagina.getByText('Cabem até 4 fotos.').waitFor();
  conferir(await pagina.getByLabel('Galeria').isDisabled(), 'com 4 fotos, não dá para pôr outra');
  await botao('Remover a página 1').tap();
  conferir((await previas.count()) === 3, 'remover tira a foto');
  await pagina.getByLabel('Galeria').setInputFiles(fotos[0]);
  await botao('Ver a página 4').waitFor();
  await fotografar('Com 4 fotos');
  await pagina.emulateMedia({ colorScheme: 'dark' });
  await fotografar('4 fotos no escuro');
  await pagina.emulateMedia({ colorScheme: 'light' });

  await botao('Ver a página 1').tap();
  await botao('Aproximar').waitFor();
  await fotografar('Página em tela cheia');
  await botao('Aproximar').tap();
  conferir(await pagina.getByRole('dialog').evaluate((d) => d.scrollWidth > 800), 'tocar aproxima a página');
  await botao('Fechar').tap();
  await botao('Afastar').waitFor({ state: 'hidden' });

  await botao('Trocar o livro').tap();
  await pagina.getByRole('dialog').getByRole('button', { name: 'Família (exemplo)' }).tap();
  await pagina.getByText('Vai para Família (exemplo)').waitFor();

  await celular.setOffline(true);
  await botao('Ler receita').tap();
  await pagina.getByText('Não consegui enviar.').waitFor();
  conferir((await previas.count()) === 4, 'sem internet, avisa e mantém as fotos');
  await celular.setOffline(false);

  await botao('Ler receita').tap();
  await pagina.waitForURL((u) => u.pathname.endsWith('/receitas/receitas'));
  await pagina.getByText('Lendo 1 receita').waitFor();
  await fotografar('Depois de enviar');
  conferir(true, 'enviou e a lista mostra a leitura');

  await pagina.close();
  await celular.close();

  // Montagem lado a lado no próprio navegador (captura só do bloco: ver LICOES.md).
  const montagem = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1560, height: 1000 } });
  await montagem.setContent(`<body style="margin:0"><div id="montagem" style="background:#e5e5e5;padding:16px;display:grid;grid-template-columns:repeat(4,360px);gap:16px;width:max-content">
    ${telas.map(([nome, png]) => `<div style="text-align:center;font:600 15px system-ui">${nome}<img src="data:image/png;base64,${png.toString('base64')}" style="width:360px;display:block;margin-top:8px;border-radius:12px"></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(dirname(saida), { recursive: true });
  writeFileSync(saida, await montagem.locator('#montagem').screenshot());
  await montagem.close();
  console.log('Captura salva em ' + saida);
} finally {
  await navegador.close();
}
