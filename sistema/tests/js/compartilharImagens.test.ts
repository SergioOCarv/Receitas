import assert from 'node:assert/strict';
import { afterEach, mock, test } from 'node:test';
import { compartilharImagens } from '../../resources/js/lib/compartilharImagens.ts';

const arquivos = [new File(['a'], 'bolo-1.jpg', { type: 'image/jpeg' }), new File(['b'], 'bolo-2.jpg', { type: 'image/jpeg' })];
const original = Object.getOwnPropertyDescriptor(globalThis, 'navigator')!;
let baixados: string[] = [];
mock.timers.enable({ apis: ['setTimeout'] }); // o endereço baixado só é solto depois de 1 minuto

/** Celular de mentira: `share` nulo é o navegador que não compartilha. */
function celular(share: ((dados: { files: File[] }) => Promise<void>) | null, aceita = true) {
    baixados = [];
    Object.defineProperty(globalThis, 'navigator', { configurable: true, value: share ? { share, canShare: () => aceita } : {} });
    const link = { href: '', download: '', click: () => baixados.push(link.download), remove() {} };
    Object.assign(globalThis, { document: { createElement: () => link, body: { append() {} } } });
}
const recusa = (nome: string) => async () => {
    throw new DOMException('x', nome);
};

afterEach(() => {
    Object.defineProperty(globalThis, 'navigator', original);
    delete (globalThis as { document?: unknown }).document;
});

test('entrega todas as imagens ao Compartilhar do Android', async () => {
    let recebidos: File[] = [];
    celular(async ({ files }) => void (recebidos = files));
    assert.equal(await compartilharImagens(arquivos), 'compartilhado');
    assert.deepEqual(recebidos, arquivos);
    assert.deepEqual(baixados, []);
});

test('fechar o Compartilhar não é erro nem baixa nada', async () => {
    celular(recusa('AbortError'));
    assert.equal(await compartilharImagens(arquivos), 'cancelado');
    assert.deepEqual(baixados, []);
});

test('se o toque venceu, pede outro; na segunda recusa, baixa', async () => {
    celular(recusa('NotAllowedError'));
    assert.equal(await compartilharImagens(arquivos), 'tocar-de-novo');
    assert.deepEqual(baixados, []);
    assert.equal(await compartilharImagens(arquivos, true), 'baixado');
    assert.deepEqual(baixados, ['bolo-1.jpg', 'bolo-2.jpg']);
});

test('celular que não compartilha, ou não aceita imagem, baixa', async () => {
    celular(null);
    assert.equal(await compartilharImagens(arquivos), 'baixado');
    assert.equal(baixados.length, 2);
    celular(recusa('AbortError'), false);
    assert.equal(await compartilharImagens(arquivos), 'baixado');
    celular(recusa('DataError'));
    assert.equal(await compartilharImagens(arquivos), 'baixado');
});
