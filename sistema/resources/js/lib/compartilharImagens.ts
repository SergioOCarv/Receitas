// Entrega as imagens da receita ao Compartilhar do Android; se ele não aceitar, baixa (passo 65).

export type Resultado = 'compartilhado' | 'cancelado' | 'tocar-de-novo' | 'baixado';

/** @param insistindo já pedimos outro toque: agora, se for recusado, baixa */
export async function compartilharImagens(arquivos: File[], insistindo = false): Promise<Resultado> {
    if (navigator.canShare?.({ files: arquivos })) {
        try {
            await navigator.share({ files: arquivos });
            return 'compartilhado';
        } catch (erro) {
            const nome = (erro as DOMException).name;
            if (nome === 'AbortError') return 'cancelado';
            // O Android só abre o Compartilhar logo depois de um toque, e gerar as imagens pode demorar mais que isso.
            if (nome === 'NotAllowedError' && !insistindo) return 'tocar-de-novo';
        }
    }

    for (const arquivo of arquivos) {
        const endereco = URL.createObjectURL(arquivo);
        const link = document.createElement('a');
        link.href = endereco;
        link.download = arquivo.name;
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(endereco), 60_000); // o navegador ainda pode estar lendo
    }
    return 'baixado';
}
