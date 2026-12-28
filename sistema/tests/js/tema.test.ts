import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { initializeTheme, tema, trocarTema } from '../../resources/js/composables/useAppearance.ts';

let celularEscuro = false;
let mudou = () => {};
let recusa = false;
const guardado = new Map<string, string>();
const classes = new Set<string>();
const barra = { content: '' };
const armazem = (f: () => unknown) => {
    if (recusa) throw new Error('recusado');
    return f();
};
Object.assign(globalThis, {
    window: { matchMedia: () => ({ get matches() { return celularEscuro; }, addEventListener: (_: string, f: () => void) => (mudou = f) }) },
    document: {
        documentElement: { classList: { toggle: (nome: string, sim: boolean) => (sim ? classes.add(nome) : classes.delete(nome)) } },
        querySelectorAll: () => [{ setAttribute: (_: string, cor: string) => (barra.content = cor) }],
    },
});
Object.defineProperty(globalThis, 'localStorage', {
    configurable: true,
    value: {
        getItem: (chave: string) => armazem(() => guardado.get(chave) ?? null),
        setItem: (chave: string, valor: string) => armazem(() => guardado.set(chave, valor)),
        removeItem: (chave: string) => armazem(() => guardado.delete(chave)),
    },
});

function abrir(escuro: boolean, escolha?: string) {
    celularEscuro = escuro;
    recusa = false;
    guardado.clear();
    if (escolha) guardado.set('bb-tema', escolha);
    initializeTheme();
}
const celularMuda = (escuro: boolean) => ((celularEscuro = escuro), mudou());

test('sem escolha, acompanha o celular', () => {
    abrir(false);
    assert.equal(tema.value, 'claro');
    celularMuda(true);
    assert.deepEqual([tema.value, classes.has('dark'), barra.content], ['escuro', true, '#17171B']);
});

test('a escolha fica guardada e vale mais que o celular', () => {
    abrir(false);
    trocarTema();
    assert.deepEqual([tema.value, guardado.get('bb-tema')], ['escuro', 'escuro']);
    initializeTheme();
    assert.equal(tema.value, 'escuro');
    celularMuda(true);
    celularMuda(false);
    assert.equal(tema.value, 'escuro');
});

test('voltar ao tema do celular faz o app segui-lo de novo', () => {
    abrir(false, 'escuro');
    trocarTema();
    assert.deepEqual([tema.value, guardado.size], ['claro', 0]);
    celularMuda(true);
    assert.equal(tema.value, 'escuro');
});

test('valor estranho é ignorado, e sem armazenamento a troca vale na hora', () => {
    abrir(true, 'roxo');
    assert.equal(tema.value, 'escuro');
    recusa = true;
    initializeTheme();
    trocarTema();
    assert.equal(tema.value, 'claro');
});

test('o script do <head> usa a mesma chave', () => {
    const pagina = readFileSync(new URL('../../resources/views/app.blade.php', import.meta.url), 'utf8');
    assert.ok(pagina.includes("localStorage.getItem('bb-tema')"));
});
