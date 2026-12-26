// O que é do Instagram e o que a página dele diz. Sem navegador, para dar para testar.

/** O endereço em https, se for do Instagram; senão, null. */
export function enderecoDoInstagram(link) {
    if (typeof link !== 'string' || !URL.canParse(link)) return null;
    const url = new URL(link);
    const certo = ['http:', 'https:'].includes(url.protocol) && ['instagram.com', 'www.instagram.com'].includes(url.hostname)
        && !url.port && !url.username && !url.password;
    if (!certo) return null;
    url.protocol = 'https:';
    return url.href;
}

/** O post lido, o motivo de não dar para ler, ou null enquanto a página ainda carrega. */
export function interpretar({ endereco, titulo, url, descricao, imagem }) {
    if (/^\/(accounts\/login|challenge)\b/.test(new URL(endereco).pathname)) return { erro: 'login' };

    if (descricao && url) {
        // Vem como /perfil/reel/código/ ou /reel/código/: guarda sempre a forma curta, para reconhecer o repetido.
        const post = new URL(url).pathname.match(/\/(reel|p|tv)\/([\w-]+)/);
        return post
            ? { legenda: descricao, endereco: `https://www.instagram.com/${post[1]}/${post[2]}/`, foto: imagem ?? null }
            : { erro: 'nao_e_post' };
    }

    return /não está disponível|isn['’]t available/i.test(titulo ?? '') ? { erro: 'indisponivel' } : null;
}
