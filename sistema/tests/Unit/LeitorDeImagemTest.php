<?php

namespace Tests\Unit;

use App\Support\LeitorDeImagem;
use Illuminate\Validation\ValidationException;
use Imagick;
use Tests\TestCase;

// A parte comum das fotos (perfil e receitas). Os casos de ponta a ponta estão em
// FotoPerfilTest e CriarReceitaTest.
class LeitorDeImagemTest extends TestCase
{
    private function arquivo(string $conteudo): string
    {
        $caminho = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($caminho, $conteudo);

        return $caminho;
    }

    private function erro(string $caminho, string $campo = 'foto'): ?string
    {
        try {
            app(LeitorDeImagem::class)->abrir($caminho, $campo);
        } catch (ValidationException $erro) {
            return $erro->errors()[$campo][0] ?? null;
        }

        return null;
    }

    public function test_abre_a_imagem_sem_animacao(): void
    {
        $imagem = new Imagick;
        $imagem->newImage(300, 200, 'green');
        $imagem->setImageFormat('png');

        $lida = app(LeitorDeImagem::class)->abrir($this->arquivo($imagem->getImageBlob()));

        $this->assertSame([300, 200], [$lida->width(), $lida->height()]);
        $this->assertSame(1, count($lida));
    }

    public function test_svg_disfarcado_e_recusado_no_campo_pedido(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"/>';

        $this->assertSame(LeitorDeImagem::NAO_LI, $this->erro($this->arquivo($svg), 'imagem'));
    }

    public function test_regras_de_envio_e_mensagens(): void
    {
        $this->assertContains('max:'.(15 * 1024), LeitorDeImagem::regras());
        $this->assertSame('A foto pode ter no máximo 15 MB.', LeitorDeImagem::mensagens('foto')['foto.max']);
    }
}
