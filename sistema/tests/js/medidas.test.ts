// Medidas em ícone na lista de ingredientes. Roda com o Node, sem dependência: npm test
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { separarMedidas } from '../../resources/js/lib/medidas.ts';

/** Escreve cada ícone como [xicara] ou [colher], para comparar como texto. */
const desenhar = (texto: string) =>
    separarMedidas(texto)
        .map((parte) => (typeof parte === 'string' ? parte : `[${parte.medida}]`))
        .join('');

test('troca xícara e colher, no singular e no plural, e mantém chá e sopa', () => {
    assert.equal(desenhar('2 xícaras (chá) de farinha'), '2 [xicara] (chá) de farinha');
    assert.equal(desenhar('1 colher (sopa) de manteiga'), '1 [colher] (sopa) de manteiga');
    assert.equal(desenhar('3 colheres de sopa de cacau'), '3 [colher] de sopa de cacau');
});

test('aceita sem acento, com maiúscula e o plural digitado errado', () => {
    assert.equal(desenhar('2 Xicaras de leite'), '2 [xicara] de leite');
    assert.equal(desenhar('2 colhers de mel'), '2 [colher] de mel');
});

test('aceita fração e número por extenso', () => {
    assert.equal(desenhar('1/2 xícara de óleo'), '1/2 [xicara] de óleo');
    assert.equal(desenhar('½ xícara de óleo'), '½ [xicara] de óleo');
    assert.equal(desenhar('1½ xícara de óleo'), '1½ [xicara] de óleo');
    assert.equal(desenhar('1 e 1/2 colher de sal'), '1 e 1/2 [colher] de sal');
    assert.equal(desenhar('Meia xícara de água'), 'Meia [xicara] de água');
    assert.equal(desenhar('uma colher de café'), 'uma [colher] de café');
    assert.equal(desenhar('duas xícaras de arroz'), 'duas [xicara] de arroz');
});

test('troca as duas medidas da mesma linha', () => {
    assert.equal(desenhar('1 xícara de leite e 2 colheres de açúcar'), '1 [xicara] de leite e 2 [colher] de açúcar');
});

test('sem quantidade antes, a palavra fica', () => {
    for (const texto of ['colher de pau para mexer', 'Açúcar: algumas colheres', 'xícaras para servir', '2 colheradas de mel', '3 ovos']) {
        assert.equal(desenhar(texto), texto);
    }
});

test('o ícone leva a palavra original, para o leitor de tela', () => {
    assert.deepEqual(separarMedidas('2 Xícaras de leite'), ['2 ', { medida: 'xicara', palavra: 'Xícaras' }, ' de leite']);
});
