// A imagem da receita para compartilhar (passo 64): curta com foto, longa sem foto e muito longa.
// Roda o código do app (lib/imagemDaReceita.ts) no Edge, sobre a /amostra, que já tem as fontes. Não precisa de dados de teste.
//
// Uso: node scripts/capturar-imagem.mjs   (grava docs/capturas/64-imagem.png; antes, npm run build)
// A foto é a docs/capturas/amostra-foto.jpg; sem ela, a rosquinha.
import { chromium } from 'playwright-core';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { resolve } from 'node:path';

const { build } = createRequire(resolve('sistema/package.json'))('esbuild');
const { outputFiles } = await build({ entryPoints: ['sistema/resources/js/lib/imagemDaReceita.ts'], bundle: true, write: false, format: 'iife', globalName: 'Imagem',
  // O "?raw" do Vite: o arquivo como texto.
  plugins: [{ name: 'raw', setup: (b) => {
    b.onResolve({ filter: /\?raw$/ }, (a) => ({ path: resolve(a.resolveDir, a.path.slice(0, -4)), namespace: 'raw' }));
    b.onLoad({ filter: /.*/, namespace: 'raw' }, (a) => ({ contents: readFileSync(a.path, 'utf8'), loader: 'text' }));
  } }] });
const amostra = resolve('docs/capturas/amostra-foto.jpg');
const foto = existsSync(amostra) ? `data:image/jpeg;base64,${readFileSync(amostra).toString('base64')}` : null;
const lasanha = {
  ingredientes: ['500 g de massa para lasanha', '500 g de carne moída', '2 latas de molho de tomate', '1 cebola picada', '3 dentes de alho', '2 colheres (sopa) de azeite', '300 g de presunto', '400 g de muçarela', '2 colheres (sopa) de manteiga', '2 colheres (sopa) de farinha de trigo', '500 ml de leite', '1 pitada de noz-moscada', 'Sal e pimenta a gosto', '50 g de parmesão ralado'],
  passos: ['Aqueça o azeite e doure a cebola e o alho.', 'Junte a carne e refogue até secar a água. Tempere com sal e pimenta.', 'Acrescente o molho de tomate e cozinhe por 15 minutos em fogo baixo.', 'Em outra panela, derreta a manteiga e misture a farinha até dourar.', 'Despeje o leite aos poucos, mexendo sem parar, até engrossar. Tempere com a noz-moscada.', 'Cozinhe a massa conforme a embalagem e escorra.', 'Num refratário, alterne camadas de molho, massa, presunto, muçarela e molho branco.', 'Termine com muçarela e parmesão.', 'Asse em forno a 200 °C por 30 minutos, até dourar.', 'Espere 10 minutos antes de cortar.'],
};
const receitas = [
  ['Curta, com foto', 1, { titulo: 'Panquecas americanas', foto, tipos: [{ slug: 'quente' }], ingredientes: ['1½ xícara de farinha de trigo', '2 colheres (sopa) de açúcar', '1 colher (sopa) de fermento em pó', '1 pitada de sal', '1¼ xícara de leite', '1 ovo'], passos: ['Misture a farinha, o açúcar, o fermento e o sal.', 'Em outra tigela, bata o leite e o ovo.', 'Junte tudo e doure ¼ de xícara por vez na frigideira untada.'] }],
  ['Longa, sem foto', 2, { titulo: 'Lasanha à bolonhesa', foto: null, tipos: [{ slug: 'assado' }], ...lasanha }],
  ['Muito longa, com foto que não abre', 3, { titulo: 'Lasanha à bolonhesa com molho branco da minha avó', foto: '/nao-existe.jpg', tipos: [], ingredientes: [...lasanha.ingredientes, ...lasanha.ingredientes.slice(0, 11)], passos: [...lasanha.passos, ...lasanha.passos.slice(0, 7)] }],
  ['Com partes', 1, { titulo: 'Pavê moça', foto: null, tipos: [{ slug: 'sobremesa' }], ingredientes: ['2 colheres de licor', '[Creme] 3 gemas', '[Creme] 1 caixinha de leite condensado', '[Creme] Meia colher de sopa de amido de milho', '[Cobertura] 3 claras', '[Cobertura] 6 colheres de sopa de açúcar'], passos: ['Leve o creme ao fogo baixo, mexendo até engrossar.', 'Bata as claras com o açúcar.', 'Monte em camadas e gele por 4 horas.'] }],
];

const navegador = await chromium.launch({ channel: 'msedge', headless: true });
try {
  const pagina = await navegador.newPage({ viewport: { width: 360, height: 760 }, isMobile: true, hasTouch: true, colorScheme: 'dark' });
  pagina.setDefaultTimeout(20000);
  await pagina.goto('http://localhost:8085/receitas/amostra', { waitUntil: 'networkidle' });
  await pagina.addScriptTag({ content: outputFiles[0].text + ';window.Imagem = Imagem;' });

  const blocos = [];
  for (const [rotulo, quantas, receita] of receitas) {
    const { ms, imagens } = await pagina.evaluate(async (dados) => {
      const inicio = performance.now();
      const arquivos = await window.Imagem.gerarImagens(dados);
      const ms = Math.round(performance.now() - inicio);
      const imagens = [];
      for (const arquivo of arquivos) {
        const { width, height } = await createImageBitmap(arquivo);
        const url = await new Promise((pronto) => { const r = new FileReader(); r.onload = () => pronto(r.result); r.readAsDataURL(arquivo); });
        imagens.push({ nome: arquivo.name, tipo: arquivo.type, kb: Math.round(arquivo.size / 1024), medida: `${width}x${height}`, url });
      }
      return { ms, imagens };
    }, receita);
    console.log(`${rotulo}: ${ms} ms; ${imagens.map((i) => `${i.nome} ${i.medida} ${i.kb} kB`).join('; ')}`);
    if (imagens.length !== quantas || imagens.some((i) => i.medida !== '1080x1920' || i.tipo !== 'image/jpeg')) throw new Error(`Falhou: ${rotulo} deveria dar ${quantas} imagem(ns) de 1080x1920`);
    blocos.push([rotulo, imagens]);
  }
  await pagina.close();
  const perto = await navegador.newPage({ viewport: { width: 1080, height: 320 } });
  await perto.setContent(`<body style="margin:0;height:320px;overflow:hidden;position:relative"><img src="${blocos[1][1][0].url}" style="position:absolute;bottom:0"></body>`);
  await perto.waitForLoadState('load');
  writeFileSync(resolve('docs/capturas/64-rodape.png'), await perto.screenshot());
  await perto.close();

  const montagem = await navegador.newPage({ deviceScaleFactor: 1.2, viewport: { width: 2300, height: 800 } });
  await montagem.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:18px;display:flex;gap:26px;width:max-content">
    ${blocos.map(([t, imagens]) => `<div><div style="font:600 15px system-ui;margin-bottom:8px">${t}</div><div style="display:flex;gap:10px">${imagens.map((i) => `<img src="${i.url}" style="width:324px;display:block">`).join('')}</div></div>`).join('')}</div></body>`);
  await montagem.waitForLoadState('load');
  mkdirSync(resolve('docs/capturas'), { recursive: true });
  writeFileSync(resolve('docs/capturas/64-imagem.png'), await montagem.locator('#m').screenshot());
  await montagem.close();
} finally {
  await navegador.close();
}
