<?php

namespace App\Acoes;

use App\Models\User;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Imagick;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Grava a foto do perfil: quadrada, 400×400, em JPEG e sem os dados escondidos do arquivo
 * (local onde foi tirada, modelo do celular). A foto anterior é apagada.
 */
class SalvarFotoPerfil
{
    public const TIPOS = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];

    private const LADO = 400;

    /** Acima disso a imagem nem é aberta: ocuparia memória demais (câmeras vão até uns 50 milhões). */
    private const MAXIMO_DE_PONTOS = 64_000_000;

    private const NAO_LI = 'Não consegui ler esta imagem. Tente outra.';

    public function executar(User $usuario, UploadedFile $arquivo): void
    {
        $caminho = "perfis/{$usuario->id}-".Str::random(20).'.jpg';
        Storage::disk('public')->put($caminho, $this->quadrada($arquivo->getRealPath()));

        $anterior = $usuario->foto;
        $usuario->forceFill(['foto' => $caminho])->save();

        if ($anterior) {
            Storage::disk('public')->delete($anterior);
        }
    }

    private function quadrada(string $origem): string
    {
        // Confere o conteúdo de verdade antes de entregar o arquivo ao ImageMagick,
        // que também abre formatos que aqui não interessam (SVG, PDF...).
        if (! in_array((new finfo(FILEINFO_MIME_TYPE))->file($origem), self::TIPOS, true)) {
            $this->recusar(self::NAO_LI);
        }

        try {
            // Só o cabeçalho, para saber o tamanho.
            $cabecalho = new Imagick;
            $cabecalho->pingImage($origem);

            if ($cabecalho->getImageWidth() * $cabecalho->getImageHeight() > self::MAXIMO_DE_PONTOS) {
                $this->recusar('Esta imagem é grande demais. Tente outra.');
            }

            return (string) ImageManager::imagick(strip: true)
                ->read($origem)
                ->removeAnimation()
                ->cover(self::LADO, self::LADO)
                ->toJpeg(85);
        } catch (ValidationException $erro) {
            throw $erro;
        } catch (Throwable $erro) {
            report($erro);
            $this->recusar(self::NAO_LI);
        }
    }

    private function recusar(string $mensagem): never
    {
        throw ValidationException::withMessages(['foto' => $mensagem]);
    }
}
