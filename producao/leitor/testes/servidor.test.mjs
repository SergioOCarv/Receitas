import assert from 'node:assert/strict';
import { after, before, test } from 'node:test';
import { criarServidor } from '../servidor.mjs';

let base, servidor;
let aoMesmoTempo = 0;
let maximo = 0;

const lerInstagram = async (endereco) => {
    maximo = Math.max(maximo, ++aoMesmoTempo);
    await new Promise((ok) => setTimeout(ok, 50));
    aoMesmoTempo--;
    if (endereco.includes('quebra')) throw new Error('navegador caiu');
    return { legenda: endereco };
};

before(async () => {
    servidor = criarServidor({ lerInstagram, lerYoutube: async (endereco) => ({ fala: endereco }), avisar: () => {} });
    await new Promise((ok) => servidor.listen(0, '127.0.0.1', ok));
    base = `http://127.0.0.1:${servidor.address().port}`;
});
after(() => servidor.close());

const pedir = async (corpo, caminho = '/instagram') => {
    const r = await fetch(base + caminho, { method: 'POST', body: typeof corpo === 'string' ? corpo : JSON.stringify(corpo) });
    return [r.status, await r.json()];
};

test('lê o endereço pedido', async () => {
    assert.deepEqual(await pedir({ endereco: 'https://www.instagram.com/p/a/' }), [200, { legenda: 'https://www.instagram.com/p/a/' }]);
});

test('cada caminho só aceita o próprio site', async () => {
    const video = 'https://www.youtube.com/watch?v=T1wIU_EYhS4';
    assert.deepEqual(await pedir({ endereco: video }, '/youtube'), [200, { fala: video }]);
    assert.equal((await pedir({ endereco: video }))[0], 422);
    assert.equal((await pedir({ endereco: 'https://www.instagram.com/p/a/' }, '/youtube'))[0], 422);
    assert.equal((await pedir({}, '/toString'))[0], 404);
});

test('recusa endereço de outro site', async () => {
    assert.deepEqual(await pedir({ endereco: 'http://192.168.0.1/' }), [422, { erro: 'endereco' }]);
});

test('recusa pedido inválido, grande demais ou de outro caminho', async () => {
    assert.equal((await pedir('{'))[0], 422);
    assert.equal((await pedir('null'))[0], 422);
    assert.equal((await pedir({ endereco: 'https://www.instagram.com/' + 'a'.repeat(20_000) }))[0], 413);
    assert.equal((await pedir({}, '/outro'))[0], 404);
});

test('uma leitura por vez, e uma que quebra não trava as outras', async () => {
    maximo = 0;
    const respostas = await Promise.all(['a', 'quebra', 'b'].map((p) => pedir({ endereco: `https://www.instagram.com/p/${p}/` })));

    assert.deepEqual(respostas.map(([status]) => status), [200, 500, 200]);
    assert.deepEqual(respostas[1][1], { erro: 'falha' });
    assert.equal(maximo, 1);
});
