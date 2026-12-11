<?php

namespace App\Support;

use finfo;
use Illuminate\Validation\ValidationException;
use Imagick;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * A parte comum das fotos enviadas (perfil, passo 25; receitas, passo 32): confere o
 * tipo real do arquivo, recusa imagens grandes demais antes de abri-las e devolve a
 * imagem sem os dados escondidos (local onde foi tirada, modelo do celular) e sem animação.
 * Qualquer problema vira um erro de formulário em português, no campo informado.
 */
class LeitorDeImagem
{
    public const TIPOS = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];

    public const NAO_LI = 'Não consegui ler esta imagem. Tente outra.';

    public const GRANDE_DEMAIS = 'Esta imagem é grande demais. Tente outra.';

    /** Tamanho máximo do envio, em KB (15 MB). */
    private const MAXIMO_KB = 15 * 1024;

    /** Soma de todos os quadros. Acima disso a imagem nem é aberta (câmeras vão até uns 50 milhões). */
    private const MAXIMO_DE_PONTOS = 64_000_000;

    /** Foto não precisa de animação: poucos quadros ainda passam (algumas HEIC têm mais de um). */
    private const MAXIMO_DE_QUADROS = 20;

    /** Regras de validação do arquivo enviado (sem o "required", que depende do formulário). */
    public static function regras(): array
    {
        return ['bail', 'file', 'max:'.self::MAXIMO_KB, 'mimetypes:'.implode(',', self::TIPOS)];
    }

    /** @return array<string, string> */
    public static function mensagens(string $campo): array
    {
        return [
            "{$campo}.required" => 'Escolha uma foto.',
            "{$campo}.uploaded" => 'Não consegui receber a foto. Ela pode ter no máximo 15 MB.',
            "{$campo}.file" => 'Escolha uma foto.',
            "{$campo}.max" => 'A foto pode ter no máximo 15 MB.',
            "{$campo}.mimetypes" => 'Envie uma foto (JPEG, PNG, WebP ou HEIC).',
        ];
    }

    public function abrir(string $origem, string $campo = 'foto'): ImageInterface
    {
        // Confere o conteúdo de verdade antes de entregar o arquivo ao ImageMagick,
        // que também abre formatos que aqui não interessam (SVG, PDF...).
        if (! in_array((new finfo(FILEINFO_MIME_TYPE))->file($origem), self::TIPOS, true)) {
            $this->recusar($campo, self::NAO_LI);
        }

        try {
            $this->limitarImageMagick();

            // Só o cabeçalho, para saber o número de quadros e o tamanho de cada um.
            $cabecalho = new Imagick;
            $cabecalho->pingImage($origem);

            if ($cabecalho->getNumberImages() > self::MAXIMO_DE_QUADROS) {
                $this->recusar($campo, self::GRANDE_DEMAIS);
            }

            $pontos = 0;
            foreach ($cabecalho as $quadro) {
                $pontos += $quadro->getImageWidth() * $quadro->getImageHeight();
            }

            if ($pontos > self::MAXIMO_DE_PONTOS) {
                $this->recusar($campo, self::GRANDE_DEMAIS);
            }

            return ImageManager::imagick(strip: true)->read($origem)->removeAnimation(0);
        } catch (ValidationException $erro) {
            throw $erro;
        } catch (Throwable $erro) {
            report($erro);
            $this->recusar($campo, self::NAO_LI);
        }
    }

    /**
     * Teto de memória e disco do ImageMagick, que não obedece ao memory_limit do PHP.
     * Passando da memória, ele usa o disco; passando do disco, desiste da imagem.
     */
    private function limitarImageMagick(): void
    {
        $mega = 1024 * 1024;

        Imagick::setResourceLimit(Imagick::RESOURCETYPE_MEMORY, 256 * $mega);
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_MAP, 512 * $mega);
        Imagick::setResourceLimit(Imagick::RESOURCETYPE_DISK, 1024 * $mega);
    }

    private function recusar(string $campo, string $mensagem): never
    {
        throw ValidationException::withMessages([$campo => $mensagem]);
    }
}
