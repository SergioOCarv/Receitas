import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { buscarFotos } from '../../resources/js/lib/fotosOriginais.ts';

const original = globalThis.fetch;
afterEach(() => (globalThis.fetch = original));
const responder = (tipo: string, status = 200) =>
    (globalThis.fetch = async (endereco) => new Response(`foto ${endereco}`, { status, headers: { 'Content-Type': tipo } }));

test('uma foto leva só o nome da receita', async () => {
    responder('image/jpeg');
    const [foto, ...resto] = await buscarFotos(['a'], 'bolo');
    assert.deepEqual([foto.name, foto.type, await foto.text(), resto.length], ['bolo.jpg', 'image/jpeg', 'foto a', 0]);
});

test('várias fotos vão todas, numeradas e na ordem', async () => {
    responder('image/jpeg');
    const fotos = await buscarFotos(['a', 'b'], 'bolo');
    assert.deepEqual(await Promise.all(fotos.map(async (f) => [f.name, await f.text()])), [['bolo-1.jpg', 'foto a'], ['bolo-2.jpg', 'foto b']]);
});

test('erro do servidor ou tela de login não viram foto', async () => {
    responder('image/jpeg', 404);
    await assert.rejects(buscarFotos(['a'], 'bolo'));
    responder('text/html; charset=utf-8');
    await assert.rejects(buscarFotos(['a'], 'bolo'));
});
