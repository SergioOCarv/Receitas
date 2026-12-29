// As fotos da receita em letra cursiva como arquivos, para o Compartilhar do Android (C-126).

/** Uma foto: "bolo-da-lucia.jpg". Mais de uma: "bolo-da-lucia-1.jpg", "bolo-da-lucia-2.jpg"... */
export async function buscarFotos(enderecos: string[], nome: string): Promise<File[]> {
    return Promise.all(
        enderecos.map(async (endereco, i) => {
            const resposta = await fetch(endereco);
            const foto = await resposta.blob();
            // Sem entrar no app, o servidor devolve a tela de login no lugar da foto.
            if (!resposta.ok || !foto.type.startsWith('image/')) throw new Error(`Foto original: ${resposta.status}`);
            return new File([foto], `${nome}${enderecos.length > 1 ? `-${i + 1}` : ''}.jpg`, { type: 'image/jpeg' });
        }),
    );
}
