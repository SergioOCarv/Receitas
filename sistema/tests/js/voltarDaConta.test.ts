import assert from 'node:assert/strict';
import test from 'node:test';
import { enderecoDaLista } from '../../resources/js/lib/enderecoDaLista.ts';
import { veioDoMenu, voltarDaConta } from '../../resources/js/lib/voltarDaConta.ts';

Object.assign(globalThis, { route: (nome: string) => `/${nome}` });

test('sem passar pelo menu, volta para "Minha conta"', () => {
    assert.equal(voltarDaConta(), '/conta');
});

test('pelo menu, volta para a lista, com a busca e os filtros', () => {
    veioDoMenu.value = true;
    assert.equal(voltarDaConta(), '/receitas.index');
    enderecoDaLista.value = '/receitas?busca=bolo';
    assert.equal(voltarDaConta(), '/receitas?busca=bolo');
});
