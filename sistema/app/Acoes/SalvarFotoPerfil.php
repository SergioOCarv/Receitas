<?php

namespace App\Acoes;

use App\Models\User;
use App\Support\LeitorDeImagem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Grava a foto do perfil: quadrada, 400×400, em JPEG e sem os dados escondidos do arquivo
 * (as conferências e limites ficam no LeitorDeImagem). A foto anterior é apagada.
 */
class SalvarFotoPerfil
{
    private const LADO = 400;

    public function __construct(private LeitorDeImagem $leitor) {}

    public function executar(User $usuario, UploadedFile $arquivo): void
    {
        $quadrada = (string) $this->leitor->abrir($arquivo->getRealPath())
            ->cover(self::LADO, self::LADO)
            ->toJpeg(85);

        $caminho = "perfis/{$usuario->id}-".Str::random(20).'.jpg';
        Storage::disk('public')->put($caminho, $quadrada);

        $anterior = $usuario->foto;
        $usuario->forceFill(['foto' => $caminho])->save();

        if ($anterior) {
            Storage::disk('public')->delete($anterior);
        }
    }
}
