import assert from 'node:assert/strict';
import test from 'node:test';
import { atualizarListaAoVoltar } from '../../resources/js/lib/listaAoVoltar.ts';
import { semInternet } from '../../resources/js/lib/semInternet.ts';

type Ouvinte = (evento: { detail: Record<string, unknown> }) => void;
let voltar = () => {};
Object.assign(globalThis, { window: { addEventListener: (nome: string, f: () => void) => nome === 'popstate' && (voltar = f) } });

function montar() {
    const ouvintes: Record<string, Ouvinte> = {};
    const pedidos: Record<string, any>[] = [];
    let cancelados = 0;
    const inertia = {
        on: (nome: string, f: Ouvinte) => ((ouvintes[nome] = f), () => {}),
        reload: (opcoes: Record<string, any>) => {
            ouvintes.before({ detail: { visit: opcoes } });
            pedidos.push(opcoes);
            opcoes.onCancelToken({ cancel: () => cancelados++ });
        },
    };
    atualizarListaAoVoltar(inertia as never);
    return {
        pedidos,
        cancelados: () => cancelados,
        abrir: (component: string, props = {}) => ouvintes.navigate({ detail: { page: { component, props } } }),
        enviar: (evento: 'start' | 'finish') => ouvintes[evento]({ detail: { visit: { method: 'post' } } }),
        visitar: (only: string[] = []) => ouvintes.before({ detail: { visit: { only } } }),
    };
}

test('só a lista que veio do histórico é atualizada, inteira e no lugar', () => {
    const app = montar();
    app.abrir('receitas/Lista');
    assert.equal(app.pedidos.length, 0);

    voltar();
    app.abrir('receitas/Lista');
    assert.equal(app.pedidos.length, 1);
    assert.deepEqual(app.pedidos[0].reset, ['receitas']);
    assert.equal(app.pedidos[0].headers['X-Lista-Inteira'], '1');
    assert.ok(app.pedidos[0].only.includes('receitas') && !app.pedidos[0].only.includes('avisos'));

    app.abrir('receitas/Lista');
    voltar();
    app.abrir('receitas/Receita');
    app.abrir('receitas/Lista');
    assert.equal(app.pedidos.length, 1);
});

test('sem internet, ou na lista guardada no celular, não pergunta nada', () => {
    const app = montar();
    voltar();
    app.abrir('receitas/Lista', { semConexao: true });
    semInternet.value = true;
    voltar();
    app.abrir('receitas/Lista');
    semInternet.value = false;
    assert.equal(app.pedidos.length, 0);
});

test('voltar antes de a estrela terminar atualiza de novo no fim do envio', () => {
    const app = montar();
    app.enviar('start');
    voltar();
    app.abrir('receitas/Lista');
    assert.equal(app.pedidos.length, 1);
    app.enviar('finish');
    assert.equal(app.pedidos.length, 2);

    app.abrir('receitas/Receita');
    app.enviar('start');
    app.enviar('finish');
    assert.equal(app.pedidos.length, 2);
});

test('quem filtra ou sai antes da resposta não é atropelado; a pergunta das leituras não cancela', () => {
    const app = montar();
    voltar();
    app.abrir('receitas/Lista');
    app.visitar(['lendo']);
    assert.equal(app.cancelados(), 0);
    app.visitar();
    app.visitar();
    assert.equal(app.cancelados(), 1);
});
