import assert from 'node:assert/strict';
import { beforeEach, mock, test } from 'node:test';
import { acompanhar, avisar, barrado, recado, semInternet } from '../../resources/js/lib/semInternet.ts';

mock.timers.enable({ apis: ['setTimeout', 'Date'] });

type Ouvinte = (evento: unknown) => unknown;
const ouvintes: Record<string, Ouvinte> = {};
let resposta: number | null = null; // nulo: a rede falha
let perguntas = 0;
let recarregou = 0;
let aba: 'visible' | 'hidden' = 'visible';

const ouvir = (nome: string, ouvinte: Ouvinte) => void (ouvintes[nome] = ouvinte);
Object.defineProperty(globalThis, 'navigator', { configurable: true, value: { onLine: true } });
Object.assign(globalThis, {
    window: { addEventListener: ouvir },
    document: { addEventListener: ouvir, get visibilityState() { return aba; } },
    fetch: async () => {
        perguntas++;
        if (resposta === null) throw new TypeError('Failed to fetch');
        return { status: resposta };
    },
});
acompanhar({ on: (nome: string, ouvinte: Ouvinte) => ouvir(nome, ouvinte), reload: () => recarregou++ } as never, () => 'https://app/sem-conexao');

const assentar = () => new Promise<void>((pronto) => setImmediate(pronto));
async function passar(ms: number) {
    mock.timers.tick(ms);
    await assentar();
}
/** Dispara um evento do Inertia e diz se ele foi barrado. */
function evento(nome: string, detail: object) {
    let barrou = false;
    ouvintes[nome]({ detail, preventDefault: () => (barrou = true) });
    return barrou;
}
const abrir = (semConexao = false, component = 'receitas/Lista') => evento('navigate', { page: { component, props: semConexao ? { semConexao } : {} } });
const falhou = (headers = {}) => evento('exception', { exception: { code: 'ERR_NETWORK', config: { headers } } });

beforeEach(async () => {
    aba = 'visible';
    resposta = 200;
    ouvintes.online({});
    await passar(20_000);
    abrir();
    resposta = null;
    perguntas = recarregou = 0;
    recado.value = '';
    assert.equal(semInternet.value, false);
});

test('com internet, nada é barrado', () => {
    assert.equal(barrado(), false);
    assert.equal(recado.value, '');
});

test('sem internet, barra e mostra o recado, que some sozinho', async () => {
    ouvintes.offline({});
    assert.equal(barrado('Sem internet. Não deu para favoritar.'), true);
    assert.equal(recado.value, 'Sem internet. Não deu para favoritar.');
    await passar(3000);
    avisar(); // um recado novo recomeça a contagem
    await passar(3000);
    assert.equal(recado.value, 'Sem internet. Tente de novo quando a conexão voltar.');
    await passar(2000);
    assert.equal(recado.value, '');
});

test('a falha de rede de um toque vira recado, não erro', () => {
    assert.equal(falhou(), true);
    assert.equal(semInternet.value, true);
    assert.notEqual(recado.value, '');
});

test('a pergunta de tempos em tempos falha em silêncio', () => {
    assert.equal(falhou({ 'X-Inertia-Partial-Data': 'lendo' }), true);
    assert.equal(semInternet.value, true);
    assert.equal(recado.value, '');
});

test('outro erro do programa continua aparecendo', () => {
    assert.equal(evento('exception', { exception: new Error('defeito') }), false);
    assert.equal(semInternet.value, false);
});

test('servidor fora do ar vale como sem internet; outra resposta, não', () => {
    assert.equal(evento('invalid', { response: { status: 500 } }), false);
    assert.equal(semInternet.value, false);
    assert.equal(evento('invalid', { response: { status: 503 } }), true);
    assert.equal(semInternet.value, true);
});

test('a tela do Compartilhar tem o próprio aviso', () => {
    abrir(false, 'importacao/Compartilhar');
    falhou();
    assert.equal(recado.value, '');
});

test('tela guardada acende a faixa; a volta da conexão apaga e recarrega', async () => {
    abrir(true);
    assert.equal(semInternet.value, true);
    await passar(5000);
    assert.equal(semInternet.value, true);
    assert.equal(recarregou, 0);
    resposta = 200;
    await passar(5000);
    assert.equal(semInternet.value, false);
    assert.equal(recarregou, 1);
});

test('tela comum não recarrega na volta: pode haver texto digitado', async () => {
    ouvintes.offline({});
    resposta = 200;
    ouvintes.online({});
    await assentar();
    assert.equal(semInternet.value, false);
    assert.equal(recarregou, 0);
});

test('manutenção não conta como volta, e as perguntas não disparam em série', async () => {
    resposta = 503;
    abrir(true);
    for (let i = 0; i < 20; i++) await passar(500);
    assert.equal(semInternet.value, true);
    assert.ok(perguntas >= 1 && perguntas <= 3, `${perguntas} perguntas em 10 s`);
});

test('com o app escondido, não pergunta; ao voltar para ele, pergunta', async () => {
    ouvintes.offline({});
    aba = 'hidden';
    await passar(30_000);
    assert.equal(perguntas, 0);
    aba = 'visible';
    resposta = 200;
    ouvintes.visibilitychange({});
    await assentar();
    assert.equal(semInternet.value, false);
});
