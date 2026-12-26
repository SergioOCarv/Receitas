/** O mesmo do servidor (App\Acoes\PrepararPagina): mais que isso a leitura não aproveita. */
const LADO = 2000;

/** Reduz a foto da página no celular, para o envio ser rápido. Se não der (HEIC, por exemplo), devolve a original. */
export async function reduzirFoto(original: File): Promise<File> {
    try {
        const imagem = await createImageBitmap(original, { imageOrientation: 'from-image' });
        const escala = LADO / Math.max(imagem.width, imagem.height);
        if (escala >= 1) {
            imagem.close();
            return original;
        }

        const tela = document.createElement('canvas');
        tela.width = Math.round(imagem.width * escala);
        tela.height = Math.round(imagem.height * escala);
        // Sem o willReadFrequently, alguns navegadores devolvem a imagem vazia.
        const desenho = tela.getContext('2d', { willReadFrequently: true })!;
        desenho.imageSmoothingQuality = 'high';
        desenho.drawImage(imagem, 0, 0, tela.width, tela.height);
        imagem.close();

        const jpeg = await new Promise<Blob | null>((pronto) => tela.toBlob(pronto, 'image/jpeg', 0.88));
        return jpeg ? new File([jpeg], original.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : original;
    } catch {
        return original;
    }
}
