// Protótipo do botão de tema (C-113) sobre as telas reais: grava docs/prototipos/botao-tema.png.
// Antes: usuario-teste.php criar e receitas-de-teste.php criar.
import { chromium } from 'playwright-core';
import { readFileSync, writeFileSync } from 'node:fs';

const base = 'http://localhost:8085/receitas';
const bib = '../../Biblioteca-Codigos/componentes/botao-tema-bolinha/botao-tema-bolinha';
const [css, js] = [readFileSync(`${bib}.css`, 'utf8'), readFileSync(`${bib}.js`, 'utf8')];
const sol = '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/>';
const lua = '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>';
const navegador = await chromium.launch({ channel: 'msedge', headless: true });
try {
  const celular = await navegador.newContext({ viewport: { width: 360, height: 640 }, deviceScaleFactor: 2, isMobile: true, hasTouch: true, locale: 'pt-BR' });
  const pagina = await celular.newPage();
  await pagina.goto(`${base}/login`, { waitUntil: 'networkidle' });
  await pagina.fill('#email', 'teste@bombocado.local');
  await pagina.fill('#password', 'senha-de-teste-123');
  await Promise.all([pagina.waitForURL((u) => !u.pathname.endsWith('/login')), pagina.click('button[type="submit"]')]);

  const foto = async (modelo, tela, tema) => {
    await pagina.emulateMedia({ colorScheme: tema });
    await pagina.goto(`${base}/receitas`, { waitUntil: 'networkidle' });
    if (tela === 'receita') {
      await pagina.getByText('Frango assado com batatas').click();
      await pagina.getByLabel('Mais opções').waitFor();
      await pagina.waitForLoadState('networkidle');
    }
    if (modelo === 'bolinha') await pagina.addStyleTag({ content: css });
    await pagina.evaluate(({ modelo, tela, tema, desenho }) => {
      const botao = document.createElement('button');
      if (modelo === 'bolinha') {
        document.documentElement.dataset.tema = tema === 'dark' ? 'escuro' : 'claro';
        botao.dataset.tb = '';
        botao.style.cssText = '--tb-tam:36px';
      } else {
        const fundo = tela === 'receita' ? 'color-mix(in srgb, var(--bb-fundo) 85%, transparent)' : 'var(--bb-campo)';
        const lado = tela === 'receita' ? 44 : 38;
        botao.style.cssText = `width:${lado}px;height:${lado}px;border-radius:50%;background:${fundo};display:grid;place-items:center;flex:none`;
        botao.innerHTML = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${desenho}</svg>`;
      }
      if (tela === 'receita') {
        const estrela = document.querySelector('nav [aria-pressed]');
        estrela.classList.remove('ml-auto');
        botao.style.marginLeft = 'auto';
        estrela.before(botao);
      } else {
        const perfil = document.querySelector('header a[aria-label="Minha conta"]');
        const par = document.createElement('div');
        par.style.cssText = 'display:flex;align-items:center;gap:10px';
        perfil.before(par);
        par.append(botao, perfil);
      }
    }, { modelo, tela, tema, desenho: tema === 'dark' ? lua : sol });
    if (modelo === 'bolinha') await pagina.addScriptTag({ content: js });
    await pagina.evaluate(() => document.fonts.ready);
    await pagina.waitForTimeout(900);
    return (await pagina.screenshot({ clip: { x: 0, y: 0, width: 360, height: 420 } })).toString('base64');
  };
  const linhas = [];
  for (const [titulo, modelo, tela] of [
    ['Opção A · Bolinha da sua biblioteca, ao lado da foto', 'bolinha', 'lista'],
    ['Opção B · Botão simples, ao lado da foto', 'simples', 'lista'],
    ['Opção C · Botão simples também dentro da receita', 'simples', 'receita'],
  ]) linhas.push([titulo, await foto(modelo, tela, 'light'), await foto(modelo, tela, 'dark')]);
  await pagina.close();
  await celular.close();

  const folha = await navegador.newPage({ deviceScaleFactor: 1.5, viewport: { width: 1900, height: 700 } });
  await folha.setContent(`<body style="margin:0"><div id="m" style="background:#d9d9de;padding:20px;display:flex;gap:30px;width:max-content">${linhas.map(([t, ...f]) => `<div><p style="margin:0 0 10px;font:600 16px Segoe UI">${t}</p><div style="display:flex;gap:8px">${f.map((i) => `<img width="290" style="border-radius:12px" src="data:image/png;base64,${i}">`).join('')}</div></div>`).join('')}</div>`);
  writeFileSync('docs/prototipos/botao-tema.png', await folha.locator('#m').screenshot());
  await folha.close();
} finally {
  await navegador.close();
}
