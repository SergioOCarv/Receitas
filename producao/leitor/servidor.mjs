// Serviço do contêiner "leitor": recebe um endereço da fila do app e devolve o texto dele.
// Não tem porta publicada, nem acesso ao banco, aos segredos ou às fotos.
import { createServer } from 'node:http';
import { enderecoDoInstagram } from './instagram.mjs';

const CORPO_MAXIMO = 10_000;

export function criarServidor({ lerInstagram, avisar = console.error }) {
    let vez = Promise.resolve();

    // Uma leitura por vez: a memória do notebook não aguenta vários navegadores.
    const naVez = (leitura) => {
        const resultado = vez.then(leitura);
        vez = resultado.catch(() => {});
        return resultado;
    };

    return createServer(async (pedido, resposta) => {
        const responder = (status, corpo) => {
            resposta.writeHead(status, { 'Content-Type': 'application/json', Connection: 'close' }).end(JSON.stringify(corpo));
        };

        if (pedido.method !== 'POST' || pedido.url !== '/instagram') return responder(404, { erro: 'caminho' });

        try {
            let corpo = '';
            for await (const pedaco of pedido) {
                if (corpo.length <= CORPO_MAXIMO) corpo += pedaco;
            }
            if (corpo.length > CORPO_MAXIMO) return responder(413, { erro: 'grande' });

            const endereco = enderecoDoInstagram(lerJson(corpo)?.endereco);
            if (!endereco) return responder(422, { erro: 'endereco' });

            // Quem pediu pode ter desistido enquanto esperava a vez.
            responder(200, await naVez(() => (resposta.destroyed ? null : lerInstagram(endereco))));
        } catch (erro) {
            avisar('Falha na leitura:', erro.message.split('\n')[0]);
            responder(500, { erro: 'falha' });
        }
    });
}

function lerJson(texto) {
    try {
        return JSON.parse(texto);
    } catch {
        return null;
    }
}

if (import.meta.main) {
    const { lerInstagram } = await import('./navegador.mjs');
    criarServidor({ lerInstagram }).listen(8080, () => console.log('Leitor no ar.'));
    process.on('SIGTERM', () => process.exit(0));
}
