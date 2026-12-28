import assert from 'node:assert/strict';
import test from 'node:test';
import { agruparPorParte } from '../../resources/js/lib/partes.ts';

test('os ingredientes ficam embaixo da sua parte, e os sem parte vêm antes', () => {
    assert.deepEqual(agruparPorParte(['[Creme] 3 gemas', '2 ovos', '[Cobertura] 3 claras', '[creme] 1 lata de leite']), [
        { nome: null, itens: ['2 ovos'] },
        { nome: 'Creme', itens: ['3 gemas', '1 lata de leite'] },
        { nome: 'Cobertura', itens: ['3 claras'] },
    ]);
});

test('sem partes, é uma lista só; vazia não tem grupo', () => {
    assert.deepEqual(agruparPorParte(['3 ovos', '1 xícara [chá] de leite', '[]  sal']), [{ nome: null, itens: ['3 ovos', '1 xícara [chá] de leite', '[]  sal'] }]);
    assert.deepEqual(agruparPorParte([]), []);
});
