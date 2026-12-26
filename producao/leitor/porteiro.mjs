// Contêiner "porteiro": a única saída do leitor para a internet (C-116). Só deixa passar os sites da lista.
// O leitor fica numa rede sem internet: mesmo com um defeito no Chromium ou no yt-dlp, nada ali
// alcança a rede de casa.
import { lookup } from 'node:dns/promises';
import { createServer } from 'node:http';
import { BlockList, connect, isIPv4 } from 'node:net';

const SITES = ['instagram.com', 'cdninstagram.com', 'fbcdn.net', 'youtube.com'];
const PARADO = 60_000;
const CONEXOES = 200;

const DE_DENTRO = new BlockList();
for (const faixa of ['0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12',
    '192.0.0.0/24', '192.168.0.0/16', '198.18.0.0/15', '224.0.0.0/3']) {
    const [ip, bits] = faixa.split('/');
    DE_DENTRO.addSubnet(ip, Number(bits));
}

/** O nome do site, se o pedido for "site da lista:443"; senão, null. */
export function siteDaLista(alvo) {
    const nome = /^([a-z0-9.-]+):443$/i.exec(alvo ?? '')?.[1].toLowerCase();
    return nome && SITES.some((site) => nome === site || nome.endsWith(`.${site}`)) ? nome : null;
}

export const daInternet = (ip) => isIPv4(ip) && !DE_DENTRO.check(ip);

export function criarPorteiro({ resolver = resolverNome, conectar = (ip) => connect(443, ip), avisar = console.error } = {}) {
    // Só túnel https: qualquer pedido comum é recusado.
    const servidor = createServer((_, resposta) => resposta.writeHead(403, { Connection: 'close' }).end());
    servidor.maxConnections = CONEXOES;

    servidor.on('connect', async (pedido, cliente, inicio) => {
        const recusar = (status) => cliente.end(`HTTP/1.1 ${status} Recusado\r\n\r\n`, () => cliente.destroy());
        cliente.on('error', () => cliente.destroy());

        const site = siteDaLista(pedido.url);
        if (!site) {
            avisar('Recusado:', JSON.stringify(String(pedido.url).slice(0, 100)));
            return recusar(403);
        }

        const ip = await resolver(site).catch(() => null);
        if (!ip || !daInternet(ip)) return recusar(502);

        // Conecta no IP conferido, sem resolver o nome de novo.
        const destino = conectar(ip);
        destino.once('connect', () => {
            cliente.write('HTTP/1.1 200 OK\r\n\r\n');
            destino.write(inicio);
            destino.pipe(cliente).pipe(destino);
        });
        for (const [um, outro] of [[cliente, destino], [destino, cliente]]) {
            um.setTimeout(PARADO, () => um.destroy());
            um.on('error', () => um.destroy());
            um.on('close', () => outro.destroy());
        }
    });

    return servidor;
}

async function resolverNome(nome) {
    return (await lookup(nome, { family: 4 })).address;
}

if (import.meta.main) {
    criarPorteiro().listen(3128, () => console.log('Porteiro no ar.'));
    process.on('SIGTERM', () => process.exit(0));
}
