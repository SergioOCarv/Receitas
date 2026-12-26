// A fala de um vídeo do YouTube: o yt-dlp acha as legendas, e só uma é baixada. O vídeo não é baixado.
// A saída para a internet é o porteiro (HTTPS_PROXY no compose.yaml, que o yt-dlp e o fetch obedecem).
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import { comPausa, escolherLegenda, motivoDoErro, textoDaLegenda } from './youtube.mjs';

const LIMITE_DO_YTDLP = 35_000;
const LIMITE_DA_LEGENDA = 8_000;
const PAUSA = 10_000;

const OPCOES = ['--ignore-config', '--no-cache-dir', '--no-playlist', '--skip-download', '--ignore-no-formats-error',
    '--js-runtimes', 'node', '--socket-timeout', '10', '--retries', '1', '--extractor-retries', '1', '-J'];

export const lerYoutube = comPausa(async (endereco) => {
    try {
        const { stdout } = await promisify(execFile)('yt-dlp', [...OPCOES, '--', endereco],
            { timeout: LIMITE_DO_YTDLP, killSignal: 'SIGKILL', maxBuffer: 30 * 1024 * 1024 });

        const legenda = escolherLegenda(JSON.parse(stdout));
        if (!legenda) return { erro: 'sem_legenda' };

        const resposta = await fetch(legenda, { signal: AbortSignal.timeout(LIMITE_DA_LEGENDA) });
        if (resposta.status === 429) return { erro: 'limite' };
        if (!resposta.ok) throw new Error(`legenda respondeu ${resposta.status}`);

        const corpo = await resposta.text();
        const fala = corpo ? textoDaLegenda(JSON.parse(corpo)) : '';
        return fala ? { fala } : { erro: 'sem_legenda' };
    } catch (erro) {
        if (erro.killed || erro.name === 'TimeoutError') return { erro: 'tempo' };
        const motivo = motivoDoErro(erro.stderr ?? '');
        if (motivo) return { erro: motivo };
        throw new Error(String(erro.stderr || erro.message).trim().split('\n').at(-1).slice(0, 300));
    }
}, PAUSA);
