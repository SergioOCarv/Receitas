import assert from 'node:assert/strict';
import test from 'node:test';
import { dolar } from '../../resources/js/lib/dolar.ts';

test('milionésimos de dólar viram texto com duas casas', () => {
    assert.equal(dolar(0), 'US$ 0,00');
    assert.equal(dolar(2_000_000), 'US$ 2,00');
    assert.equal(dolar(618_400), 'US$ 0,62');
    assert.equal(dolar(9_000), 'US$ 0,01');
    assert.equal(dolar(606), 'menos de US$ 0,01');
});
