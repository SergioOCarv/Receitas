import assert from 'node:assert/strict';
import { connect, createServer } from 'node:net';
import { after, before, test } from 'node:test';
import { criarPorteiro, daInternet, siteDaLista } from '../porteiro.mjs';

let porteiro, eco;
const nomes = { 'www.youtube.com': '142.250.0.1', 'casa.youtube.com': '192.168.0.1' };

before(async () => {
    eco = createServer((s) => s.pipe(s)).listen(0, '127.0.0.1');
    porteiro = criarPorteiro({
        resolver: async (nome) => nomes[nome] ?? Promise.reject(new Error('sem nome')),
        conectar: () => connect(eco.address().port, '127.0.0.1'),
        avisar: () => {},
    });
    await new Promise((ok) => porteiro.listen(0, '127.0.0.1', ok));
});
after(() => { porteiro.close(); eco.close(); });

/** O que volta pelo túnel depois de pedir o alvo e mandar "oi". */
const pedir = (primeiraLinha) => new Promise((ok) => {
    let volta = '';
    const s = connect(porteiro.address().port, '127.0.0.1', () => s.write(`${primeiraLinha} HTTP/1.1\r\nHost: x\r\n\r\n`));
    s.on('data', (d) => {
        volta += d;
        if (volta === 'HTTP/1.1 200 OK\r\n\r\n') s.write('oi');
        if (volta.endsWith('oi')) s.destroy();
    });
    s.on('close', () => ok(volta));
    s.on('error', () => {});
});

test('só os sites da lista, só na porta 443', () => {
    assert.equal(siteDaLista('www.YouTube.com:443'), 'www.youtube.com');
    assert.equal(siteDaLista('scontent.cdninstagram.com:443'), 'scontent.cdninstagram.com');
    for (const alvo of ['www.youtube.com:80', 'golpeyoutube.com:443', 'youtube.com.golpe.com:443', '192.168.0.1:443', '[::1]:443', 'localhost:443', 'banco:3306', '', undefined]) {
        assert.equal(siteDaLista(alvo), null, String(alvo));
    }
});

test('reconhece os endereços de dentro', () => {
    for (const ip of ['127.0.0.1', '10.1.1.1', '172.17.0.1', '192.168.0.1', '100.64.0.1', '169.254.1.1', '0.0.0.0', '224.0.0.1', '255.255.255.255', '::1', 'fd00::1']) {
        assert.equal(daInternet(ip), false, ip);
    }
    assert.equal(daInternet('142.250.0.1'), true);
});

test('abre o túnel para um site da lista', async () => {
    assert.match(await pedir('CONNECT www.youtube.com:443'), / 200 OK\r\n\r\noi$/);
});

test('recusa o resto', async () => {
    assert.match(await pedir('CONNECT example.com:443'), /^HTTP\/1.1 403/);
    assert.match(await pedir('GET http://www.youtube.com/'), /^HTTP\/1.1 403/);
    assert.match(await pedir('CONNECT casa.youtube.com:443'), /^HTTP\/1.1 502/);
    assert.match(await pedir('CONNECT nada.youtube.com:443'), /^HTTP\/1.1 502/);
});
