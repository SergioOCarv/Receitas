// O que é do YouTube e o que o yt-dlp conta de um vídeo. Sem rede, para dar para testar.

const MAXIMO_DA_FALA = 25_000;
const ORIGINAL = 10;

/** O endereço do vídeo, refeito a partir do código; null se não for "watch?v=" do YouTube. */
export function enderecoDoYoutube(link) {
    if (typeof link !== 'string') return null;
    const video = /^https:\/\/www\.youtube\.com\/watch\?v=([\w-]{11})$/.exec(link)?.[1];
    return video ? `https://www.youtube.com/watch?v=${video}` : null;
}

/**
 * Uma legenda só: cada uma a mais é um pedido que o YouTube pode recusar. A escrita por gente vem antes da
 * automática, e a tradução automática fica de fora: quem traduz é a IA.
 */
export function escolherLegenda({ subtitles, automatic_captions, language, formats }) {
    const { live_chat, ...escritas } = subtitles ?? {};
    const automaticas = automatic_captions ?? {};
    // Vídeo com dublagem automática: "language" pode ser o da dublagem. O áudio original tem preferência 10.
    const original = formats?.find((formato) => formato.language_preference === ORIGINAL)?.language;
    const base = (idioma) => String(idioma).split('-')[0];
    const achar = (legendas, certo) => legendas[Object.keys(legendas).find(certo)];

    const faixas = achar(escritas, (i) => base(i) === 'pt')
        ?? achar(escritas, (i) => base(i) === base(original ?? language))
        ?? automaticas[`${base(original)}-orig`]
        ?? automaticas['pt-orig']
        ?? automaticas[`${base(language)}-orig`]
        ?? achar(automaticas, (i) => i.endsWith('-orig'))
        ?? automaticas[language]
        ?? Object.values(escritas)[0];

    return faixas?.find((faixa) => faixa.ext === 'json3')?.url ?? null;
}

/** O texto corrido de uma legenda no formato json3. */
export function textoDaLegenda(legenda) {
    const pedacos = (legenda?.events ?? []).flatMap((evento) => [...(evento.segs ?? []).map((s) => s.utf8 ?? ''), ' ']);
    return pedacos.join('').replace(/\s+/g, ' ').trim().slice(0, MAXIMO_DA_FALA);
}

/** O motivo escondido na mensagem de erro do yt-dlp; null se for desconhecido. */
export function motivoDoErro(mensagem) {
    if (/HTTP Error 429|Too Many Requests|not a bot|rate-limited/i.test(mensagem)) return 'limite';
    if (/private video|has been removed|video unavailable|no longer available|account.*terminated|members-only|confirm your age/i.test(mensagem)) return 'indisponivel';
    if (/timed out/i.test(mensagem)) return 'tempo';
    return null;
}

/** Espaça os pedidos: em sequência, o YouTube responde 429. */
export function comPausa(ler, intervalo) {
    let proxima = 0;
    return async (endereco) => {
        const falta = proxima - Date.now();
        if (falta > 0) await new Promise((ok) => setTimeout(ok, falta));
        try {
            return await ler(endereco);
        } finally {
            proxima = Date.now() + intervalo;
        }
    };
}
