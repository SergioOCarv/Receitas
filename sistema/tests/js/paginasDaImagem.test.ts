import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { ALTURA, LARGURA, montarPaginas, type Medir, type Pagina } from '../../resources/js/lib/paginasDaImagem.ts';
import { CORES_DA_IMAGEM, TIPOS } from '../../resources/js/lib/tipos.ts';

// Largura de mentira, parecida com a real: meia letra por caractere (a Unbounded é mais larga).
const medir: Medir = (texto, fonte) => texto.length * fonte.tamanho * (fonte.familia === 'titulo' ? 0.7 : 0.5);
const lista = (n: number, texto: string) => Array.from({ length: n }, (_, i) => `${texto} ${i + 1}`);
const linhas = (pagina: Pagina) => pagina.textos.map((t) => t.texto);
const tudo = (paginas: Pagina[]) => paginas.flatMap(linhas).join(' ');
const letra = (pagina: Pagina) => Math.max(...pagina.textos.filter((t) => t.fonte.familia === 'texto').map((t) => t.fonte.tamanho));

const curta = { titulo: 'Panquecas americanas', ingredientes: lista(6, '2 colheres de açúcar'), passos: lista(3, 'Misture tudo numa tigela') };
const longa = { titulo: 'Lasanha à bolonhesa', ingredientes: lista(14, '500 g de carne moída'), passos: lista(10, 'Junte a carne e refogue até secar a água, com sal e pimenta') };
const muitoLonga = { titulo: 'Feijoada', ingredientes: lista(24, '500 g de carne seca dessalgada'), passos: lista(17, 'Junte a carne e refogue até secar a água, com sal, pimenta e louro') };
/** Caso extremo: nem três bastam, e mesmo assim nada é cortado. */
const enorme = { titulo: 'Feijoada completa', ingredientes: lista(30, '500 g de carne seca dessalgada'), passos: lista(22, 'Junte a carne e refogue até secar a água, com sal, pimenta e louro') };

test('nada passa das margens nem encosta no rodapé, e nada se sobrepõe', () => {
    for (const receita of [curta, longa, muitoLonga, enorme]) {
        for (const pagina of montarPaginas(receita, medir)) {
            const corpo = pagina.textos.filter((t) => t.y < ALTURA - 100);
            for (const t of pagina.textos) assert.ok(t.x >= 60 && t.x + medir(t.texto, t.fonte) <= LARGURA - 60, t.texto);
            assert.equal(pagina.textos.length - corpo.length <= 2, true);
            assert.ok(Math.max(...corpo.map((t) => t.y)) <= ALTURA - 140);
            assert.ok(Math.min(...corpo.map((t) => t.y)) > pagina.foto);
            const alturas = [...new Set(corpo.map((t) => t.y))];
            assert.deepEqual(alturas, [...alturas].sort((a, b) => a - b));
        }
    }
});

test('a receita inteira aparece, na ordem e uma vez só', () => {
    for (const receita of [curta, longa, muitoLonga, enorme]) {
        const texto = tudo(montarPaginas(receita, medir));
        let desde = 0;
        for (const item of [...receita.ingredientes, ...receita.passos]) {
            const onde = texto.indexOf(item, desde);
            assert.ok(onde >= 0, `faltou "${item}"`);
            desde = onde + item.length;
        }
        assert.equal(texto.split(receita.passos[0] + ' ').length, 2);
    }
});

test('a curta cabe numa imagem, com a foto grande e sem número de página', () => {
    const paginas = montarPaginas(curta, medir);
    assert.equal(paginas.length, 1);
    assert.equal(letra(paginas[0]), 48);
    assert.ok(linhas(paginas[0]).includes('Bom Bocado'));
    assert.ok(!linhas(paginas[0]).some((t) => t.includes('/')));
    assert.ok(montarPaginas({ ...curta, passos: [] }, medir)[0].foto > paginas[0].foto, 'com menos texto, a foto cresce');
});

test('a longa separa: foto e ingredientes numa, preparo na outra', () => {
    const [primeira, segunda, ...resto] = montarPaginas(longa, medir);
    assert.equal(resto.length, 0);
    assert.ok(primeira.foto > 0 && segunda.foto === 0);
    assert.ok(linhas(primeira).includes('Ingredientes') && !linhas(primeira).includes('Modo de preparo'));
    assert.ok(linhas(segunda).includes('Modo de preparo') && linhas(segunda).includes('Lasanha à bolonhesa'));
    assert.ok(linhas(primeira).includes('1/2') && linhas(segunda).includes('2/2'));
});

test('a que não cabe em duas continua na terceira, com letra legível', () => {
    const paginas = montarPaginas(muitoLonga, medir);
    assert.equal(paginas.length, 3);
    assert.equal(montarPaginas(enorme, medir).length, 4);
    assert.ok(paginas.every((pagina) => letra(pagina) >= 38));
    assert.ok(paginas.flatMap(linhas).includes('Modo de preparo (continuação)'));
});

test('cada passo tem o número, e o texto fica alinhado depois dele', () => {
    const { textos } = montarPaginas({ ...curta, passos: ['Um passo comprido '.repeat(6).trim(), 'Outro'] }, medir)[0];
    const um = textos.find((t) => t.texto === '1')!;
    const doPrimeiro = textos.filter((t) => t.texto.startsWith('Um passo') || t.texto.startsWith('passo') || t.texto.startsWith('comprido'));
    assert.equal(um.y, doPrimeiro[0].y);
    assert.ok(doPrimeiro.length > 1 && doPrimeiro.every((t) => t.x === doPrimeiro[0].x && t.x > um.x));
});

test('palavra maior que a linha e item maior que a página são quebrados sem perder nada', () => {
    const palavra = 'x'.repeat(200);
    const junto = (p: Pagina[]) => tudo(p).replaceAll(' ', '');
    assert.ok(junto(montarPaginas({ ...curta, ingredientes: [palavra], passos: [] }, medir)).includes(palavra));
    const gigante = lista(700, 'mexa').join(' ');
    const paginas = montarPaginas({ titulo: 'Bolo', ingredientes: [], passos: [gigante] }, medir);
    for (const n of [1, 350, 700]) assert.ok(tudo(paginas).includes(`mexa ${n}`), `faltou ${n}`);
});

test('cada parte vira subtítulo, sem colchetes, e volta depois da quebra de página', () => {
    const paginas = montarPaginas({ titulo: 'Pavê', ingredientes: ['2 ovos', '[Creme] 3 gemas', '[Creme] 1 lata de leite', '[Cobertura] 3 claras'], passos: ['Gele.'] }, medir);
    const corpo = linhas(paginas[0]);
    assert.deepEqual(corpo.slice(corpo.indexOf('Ingredientes'), corpo.indexOf('Modo de preparo')), ['Ingredientes', '2 ovos', 'Creme', '3 gemas', '1 lata de leite', 'Cobertura', '3 claras']);
    assert.equal(paginas[0].textos.find((t) => t.texto === 'Creme')!.fonte.peso, 700);

    const partida = montarPaginas({ titulo: 'Feijoada', ingredientes: lista(60, '[Carnes] 500 g de carne seca'), passos: [] }, medir);
    const segunda = linhas(partida[1]);
    assert.equal(segunda[segunda.indexOf('Ingredientes (continuação)') + 1], 'Carnes');
    for (const pagina of partida) assert.ok(Math.max(...pagina.textos.filter((t) => t.y < ALTURA - 100).map((t) => t.y)) <= ALTURA - 140);
});

test('seção vazia não aparece', () => {
    const textos = tudo(montarPaginas({ titulo: 'Bolo', ingredientes: ['3 ovos'], passos: [] }, medir));
    assert.ok(textos.includes('Ingredientes') && !textos.includes('Modo de preparo'));
    assert.equal(montarPaginas({ titulo: 'Bolo', ingredientes: [], passos: [] }, medir).length, 1);
});

test('título muito comprido diminui na primeira e é abreviado nas outras', () => {
    const titulo = 'Bolo de fubá cremoso com goiabada e queijo da serra da canastra da minha avó Maria Aparecida de Minas';
    const paginas = montarPaginas({ ...enorme, titulo }, medir);
    const doTitulo = (p: Pagina) => p.textos.filter((t) => t.fonte.familia === 'titulo' && t.fonte.tamanho >= 48 && t.y < ALTURA - 100 && !/^(Ingred|Modo)/.test(t.texto)).map((t) => t.texto);
    assert.equal(doTitulo(paginas[0]).join(' '), titulo);
    assert.equal(doTitulo(paginas[1]).length, 2);
    assert.ok(doTitulo(paginas[1])[1].endsWith('…'));
});

test('as cores da imagem são as do tema claro', () => {
    const claro = readFileSync(new URL('../../resources/css/tema.css', import.meta.url), 'utf8').split('.dark {')[0];
    assert.deepEqual(Object.keys(CORES_DA_IMAGEM).sort(), TIPOS.map((t) => t.slug).sort());
    for (const [slug, cor] of Object.entries(CORES_DA_IMAGEM)) assert.ok(claro.includes(`--tipo-${slug}: ${cor};`), slug);
});
