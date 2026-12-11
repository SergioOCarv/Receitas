<?php

namespace App\Acoes;

use App\Models\Receita;
use App\Support\LeitorDeImagem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Foto da receita (passo 32) em duas etapas: `preparar` lê e reduz a imagem (e recusa a
 * foto ruim antes de qualquer coisa ser gravada); `gravar` põe os arquivos no disco e na
 * receita e apaga os anteriores.
 *
 * Foto: no máximo 1600 px de largura (e 3200 de altura), sem aumentar imagem pequena.
 * Miniatura da lista: 240×240, recortada no meio.
 */
class SalvarFotoReceita
{
    private const LARGURA = 1600;

    private const ALTURA = 3200;

    private const MINIATURA = 240;

    public function __construct(private LeitorDeImagem $leitor) {}

    /** @return array{foto: string, miniatura: string} os dois JPEG prontos */
    public function preparar(UploadedFile $arquivo): array
    {
        $imagem = $this->leitor->abrir($arquivo->getRealPath());

        $foto = (string) $imagem->scaleDown(self::LARGURA, self::ALTURA)->toJpeg(82);
        $miniatura = (string) $imagem->cover(self::MINIATURA, self::MINIATURA)->toJpeg(80);

        return ['foto' => $foto, 'miniatura' => $miniatura];
    }

    /** @param  array{foto: string, miniatura: string}  $preparada */
    public function gravar(Receita $receita, array $preparada): void
    {
        $disco = Storage::disk('public');
        $base = "receitas/{$receita->id}-".Str::random(20);

        $disco->put("{$base}.jpg", $preparada['foto']);
        $disco->put("{$base}-mini.jpg", $preparada['miniatura']);

        $anteriores = array_filter([$receita->foto, $receita->foto_miniatura]);
        $receita->forceFill(['foto' => "{$base}.jpg", 'foto_miniatura' => "{$base}-mini.jpg"])->save();

        $disco->delete($anteriores);
    }

    /** "Tirar a foto" (passo 34). */
    public function tirar(Receita $receita): void
    {
        $anteriores = array_filter([$receita->foto, $receita->foto_miniatura]);
        $receita->forceFill(['foto' => null, 'foto_miniatura' => null])->save();

        Storage::disk('public')->delete($anteriores);
    }
}
