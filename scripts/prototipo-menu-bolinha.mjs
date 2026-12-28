// Protótipo do menu da foto (adaptação do BIB-008 · menu-bolinha v1.0.0) sobre a tela real: grava docs/prototipos/menu-bolinha.png.
// Antes: usuario-teste.php criar e receitas-de-teste.php criar.
import { chromium } from 'playwright-core';
import { readFileSync, writeFileSync } from 'node:fs';

const base = 'http://localhost:8085/receitas';
const icone = (nome) => {
  const fonte = readFileSync(`sistema/node_modules/lucide-vue-next/dist/esm/icons/${nome}.js`, 'utf8');
  const nos = new Function(`return ${fonte.slice(fonte.indexOf('[', fonte.indexOf('createLucideIcon(')), fonte.lastIndexOf(']') + 1)}`)();
  return nos.map(([tag, { key, ...a }]) => `<${tag} ${Object.entries(a).map(([k, v]) => `${k}="${v}"`).join(' ')}/>`).join('');
};
const I = (texto, nome, extra = '') => ({ texto, svg: icone(nome), extra });
const curto = [I('Minha conta', 'user-round'), I('Meus livros', 'book-open'), I('Indicar alguém', 'user-plus'), I('Apagadas recentemente', 'trash-2'), I('Perguntas frequentes', 'circle-help'), null, I('Administração', 'shield-check'), I('Sair', 'log-out')];
const completo = [I('Minha conta', 'user-round'), I('Meus livros', 'book-open'), I('Livro padrão', 'book-marked'), I('Indicar alguém', 'user-plus'), I('Mudar a senha', 'key-round'), I('Apagadas recentemente', 'trash-2'), I('Perguntas frequentes', 'circle-help'), null, I('Administração', 'shield-check'), I('Excluir minha conta', 'user-x', 'perigo'), I('Sair', 'log-out')];
const css = `
.pm-veu{position:fixed;inset:0;z-index:50;background:rgba(0,0,0,.28)} .dark .pm-veu{background:rgba(0,0,0,.5)}
.pm{position:fixed;z-index:60;border-radius:28px;background:color-mix(in srgb,var(--bb-fundo) 82%,transparent);backdrop-filter:blur(22px) saturate(150%);
 border:1px solid color-mix(in srgb,var(--bb-texto) 14%,transparent);box-shadow:0 24px 60px rgba(0,0,0,.3);color:var(--bb-texto);padding:0 0 6px}
.pm svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
.pm-x{width:44px;height:44px;border-radius:50%;background:color-mix(in srgb,var(--bb-texto) 10%,transparent);display:grid;place-items:center;margin:5px 5px 6px auto}
.pm-i{position:relative;height:48px;display:flex;align-items:center;justify-content:flex-end;font-weight:700;font-size:15px}
.pm-i i{width:54px;display:grid;place-items:center;flex:none}
.pm-d{height:1px;margin:5px 14px;background:color-mix(in srgb,var(--bb-texto) 16%,transparent)}
.fora .pm-i span{position:absolute;right:64px;white-space:nowrap;padding:8px 12px;border-radius:11px;font-size:14px;background:var(--bb-texto);color:var(--bb-fundo);box-shadow:0 6px 18px rgba(0,0,0,.25)}
.dentro{width:262px}.dentro .pm-i span{flex:1;text-align:right;white-space:nowrap}
.perigo{color:#dc2626}.dark .perigo{color:#f87171}`;
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 640 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  const pagina = await celular.newPage();
  pagina.setDefaultTimeout(15000);
  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);
  const foto = async (modelo, itens, tema) => {
    await pagina.emulateMedia({ colorScheme: tema });
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    await pagina.addStyleTag({ content: css });
    await pagina.evaluate(({ modelo, itens }) => {
      const p = document.querySelector('header a[aria-label="Minha conta"]').getBoundingClientRect();
      const linhas = itens.map((x) => (x ? `<div class="pm-i ${x.extra}"><span>${x.texto}</span><i><svg viewBox="0 0 24 24">${x.svg}</svg></i></div>` : '<div class="pm-d"></div>')).join('');
      document.body.insertAdjacentHTML('beforeend', `<div class="pm-veu"></div><div class="pm ${modelo}" style="top:${p.top - 6}px;right:${innerWidth - p.right - 6}px"><div class="pm-x"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg></div>${linhas}</div>`);
    }, { modelo, itens });
    await pagina.waitForTimeout(400);
    return (await pagina.screenshot()).toString('base64');
  };
  const blocos = [];
  for (const [t, m, i] of [['Opção A · Barra fina, etiquetas ao lado', 'fora', curto], ['Opção B · Descrição dentro da barra', 'dentro', curto], ['Opção C · Igual à A, com todas as opções', 'fora', completo]])
    blocos.push([t, await foto(m, i, 'light'), await foto(m, i, 'dark')]);
  await celular.close();
  const folha = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1900, height: 700 } });
  await folha.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:20px;display:flex;gap:30px;width:max-content">${blocos.map(([t, ...f]) => `<div><p style="margin:0 0 10px;font:600 16px Segoe UI">${t}</p><div style="display:flex;gap:8px">${f.map((i) => `<img width="290" style="border-radius:12px" src="data:image/png;base64,${i}">`).join('')}</div></div>`).join('')}</div>`);
  writeFileSync('docs/prototipos/menu-bolinha.png', await folha.locator('#m').screenshot());
} finally {
  await navegador.close();
}
