// Redução da foto no celular, antes de enviar. Roda com o Node, com um navegador de mentira.
import assert from 'node:assert/strict';
import { beforeEach, test } from 'node:test';
import { reduzirFoto } from '../../resources/js/lib/reduzirFoto.ts';

const navegador = globalThis as unknown as Record<string, unknown>;
const foto = (nome = 'IMG_1.png') => new File(['x'.repeat(100)], nome, { type: 'image/png' });
let desenhado: number[] = [];

function comFotoDe(width: number, height: number, saida: Blob | null = new Blob(['menor'], { type: 'image/jpeg' })) {
    navegador.createImageBitmap = async () => ({ width, height, close() {} });
    navegador.document = {
        createElement: () => ({
            getContext: () => ({ drawImage: (_: unknown, ...medidas: number[]) => (desenhado = medidas) }),
            toBlob: (pronto: (b: Blob | null) => void) => pronto(saida),
        }),
    };
}

beforeEach(() => (desenhado = []));

test('reduz o lado maior para 2000 e vira JPEG, em pé ou deitada', async () => {
    comFotoDe(4000, 3000);
    const reduzida = await reduzirFoto(foto());
    assert.deepEqual(desenhado, [0, 0, 2000, 1500]);
    assert.deepEqual([reduzida.name, reduzida.type, await reduzida.text()], ['IMG_1.jpg', 'image/jpeg', 'menor']);

    comFotoDe(3000, 4000);
    await reduzirFoto(foto());
    assert.deepEqual(desenhado, [0, 0, 1500, 2000]);
});

test('a que já é pequena vai como está', async () => {
    comFotoDe(1200, 1600);
    const original = foto();
    assert.equal(await reduzirFoto(original), original);
});

test('se o navegador não abre o formato (HEIC) ou não consegue gerar, manda a original', async () => {
    const original = foto('IMG_2.heic');
    navegador.createImageBitmap = async () => {
        throw new Error('formato desconhecido');
    };
    assert.equal(await reduzirFoto(original), original);

    comFotoDe(4000, 3000, null);
    assert.equal(await reduzirFoto(original), original);
});
