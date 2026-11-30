<?php

namespace Tests\Feature\Contas;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Imagick;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

// Foto do perfil (passo 25).
class FotoPerfilTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->usuario = User::factory()->create();
    }

    private function enviar(UploadedFile $arquivo): TestResponse
    {
        return $this->actingAs($this->usuario)->post('/conta/foto', ['foto' => $arquivo]);
    }

    private function assertFotoQuadrada(): string
    {
        $caminho = $this->usuario->fresh()->foto;

        $this->assertMatchesRegularExpression("#^perfis/{$this->usuario->id}-[A-Za-z0-9]{20}\\.jpg$#", $caminho);
        Storage::disk('public')->assertExists($caminho);
        [$largura, $altura, $tipo] = getimagesizefromstring(Storage::disk('public')->get($caminho));
        $this->assertSame([400, 400, IMAGETYPE_JPEG], [$largura, $altura, $tipo]);

        return $caminho;
    }

    /** @return array<string, array{string}> */
    public static function formatos(): array
    {
        return ['jpeg' => ['foto.jpg'], 'png' => ['foto.png'], 'webp' => ['foto.webp']];
    }

    #[DataProvider('formatos')]
    public function test_a_foto_e_aceita_e_sai_quadrada_de_400(string $nome): void
    {
        $this->enviar(UploadedFile::fake()->image($nome, 1200, 700))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('conta'))
            ->assertSessionHas('status', 'Foto salva.');

        $this->assertFotoQuadrada();
    }

    public function test_foto_heic_do_celular_e_aceita(): void
    {
        $this->enviar(new UploadedFile(base_path('tests/arquivos/amostra.heic'), 'IMG_0001.heic', null, null, true))
            ->assertSessionHasNoErrors();

        $this->assertFotoQuadrada();
    }

    public function test_os_dados_escondidos_na_foto_sao_apagados(): void
    {
        $imagem = new Imagick;
        $imagem->newImage(500, 500, 'blue');
        $imagem->setImageFormat('jpeg');
        $imagem->setImageProperty('comment', 'LOCAL-SECRETO-GPS');
        $conteudo = $imagem->getImageBlob();
        $this->assertStringContainsString('LOCAL-SECRETO-GPS', $conteudo);

        $this->enviar(UploadedFile::fake()->createWithContent('gps.jpg', $conteudo))->assertSessionHasNoErrors();

        $this->assertStringNotContainsString(
            'LOCAL-SECRETO-GPS',
            Storage::disk('public')->get($this->assertFotoQuadrada()),
        );
    }

    public function test_pdf_e_recusado(): void
    {
        $this->enviar(UploadedFile::fake()->create('receita.pdf', 100, 'application/pdf'))
            ->assertSessionHasErrors(['foto' => 'Envie uma foto (JPEG, PNG, WebP ou HEIC).']);

        $this->assertNull($this->usuario->fresh()->foto);
    }

    public function test_arquivo_disfarcado_de_imagem_e_recusado(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>';

        $this->enviar(UploadedFile::fake()->createWithContent('foto.jpg', $svg))->assertSessionHasErrors('foto');

        $this->assertNull($this->usuario->fresh()->foto);
    }

    public function test_arquivo_maior_que_15_mb_e_recusado(): void
    {
        $this->enviar(UploadedFile::fake()->create('grande.jpg', 15 * 1024 + 1, 'image/jpeg'))
            ->assertSessionHasErrors(['foto' => 'A foto pode ter no máximo 15 MB.']);
    }

    public function test_imagem_quebrada_e_recusada(): void
    {
        $this->enviar(UploadedFile::fake()->createWithContent('quebrada.jpg', "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00lixo"))
            ->assertSessionHasErrors(['foto' => 'Não consegui ler esta imagem. Tente outra.']);

        $this->assertNull($this->usuario->fresh()->foto);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_imagem_com_pontos_demais_e_recusada(): void
    {
        // PNG que declara 20000x20000 pontos: é recusado pelo cabeçalho, sem abrir a imagem.
        $cabecalho = 'IHDR'.pack('N', 20000).pack('N', 20000)."\x08\x02\x00\x00\x00";
        $png = "\x89PNG\r\n\x1a\n".pack('N', 13).$cabecalho.pack('N', crc32($cabecalho))
            .pack('N', 0).'IDAT'.pack('N', crc32('IDAT'))
            .pack('N', 0).'IEND'.pack('N', crc32('IEND'));

        $this->enviar(UploadedFile::fake()->createWithContent('bomba.png', $png))->assertSessionHasErrors('foto');

        $this->assertNull($this->usuario->fresh()->foto);
    }

    private function animacao(int $quadros): UploadedFile
    {
        $animacao = new Imagick;
        for ($i = 0; $i < $quadros; $i++) {
            $animacao->newImage(60, 60, $i % 2 ? 'blue' : 'red');
            $animacao->setImageFormat('webp');
            $animacao->setImageDelay(10);
        }

        return UploadedFile::fake()->createWithContent('animada.webp', $animacao->getImagesBlob());
    }

    public function test_animacao_curta_usa_o_primeiro_quadro(): void
    {
        $this->enviar($this->animacao(3))->assertSessionHasNoErrors();

        $foto = new Imagick;
        $foto->readImageBlob(Storage::disk('public')->get($this->assertFotoQuadrada()));
        $this->assertGreaterThan(0.9, $foto->getImagePixelColor(200, 200)->getColor(1)['r']);
    }

    public function test_animacao_com_quadros_demais_e_recusada(): void
    {
        $this->enviar($this->animacao(21))
            ->assertSessionHasErrors(['foto' => 'Esta imagem é grande demais. Tente outra.']);

        $this->assertNull($this->usuario->fresh()->foto);
    }

    public function test_sem_arquivo_pede_a_foto(): void
    {
        $this->actingAs($this->usuario)->post('/conta/foto', [])
            ->assertSessionHasErrors(['foto' => 'Escolha uma foto.']);
    }

    public function test_trocar_a_foto_apaga_a_anterior(): void
    {
        $this->enviar(UploadedFile::fake()->image('um.jpg', 500, 500));
        $primeira = $this->assertFotoQuadrada();

        $this->enviar(UploadedFile::fake()->image('dois.jpg', 500, 500));
        $segunda = $this->assertFotoQuadrada();

        $this->assertNotSame($primeira, $segunda);
        $this->assertSame([$segunda], Storage::disk('public')->allFiles());
    }

    public function test_uma_foto_recusada_mantem_a_atual(): void
    {
        $this->enviar(UploadedFile::fake()->image('um.jpg', 500, 500));
        $atual = $this->assertFotoQuadrada();

        $this->enviar(UploadedFile::fake()->createWithContent('quebrada.jpg', "\xFF\xD8\xFF\xE0lixo"));

        $this->assertSame($atual, $this->assertFotoQuadrada());
    }

    public function test_a_tela_recebe_o_endereco_da_foto_e_tirar_volta_para_a_inicial(): void
    {
        $this->enviar(UploadedFile::fake()->image('um.jpg', 500, 500));
        $caminho = $this->assertFotoQuadrada();

        $this->get('/conta')->assertInertia(fn (AssertableInertia $p) => $p
            ->where('auth.user.foto', Storage::disk('public')->url($caminho)));

        $this->delete('/conta/foto')
            ->assertRedirect(route('conta'))
            ->assertSessionHas('status', 'Foto retirada.');

        $this->assertNull($this->usuario->fresh()->foto);
        Storage::disk('public')->assertMissing($caminho);
        $this->get('/conta')->assertInertia(fn (AssertableInertia $p) => $p->where('auth.user.foto', null));
    }

    public function test_tirar_sem_ter_foto_nao_da_erro(): void
    {
        $this->actingAs($this->usuario)->delete('/conta/foto')->assertRedirect(route('conta'));
    }

    public function test_visitante_nao_envia_nem_tira_foto(): void
    {
        $this->post('/conta/foto')->assertRedirect(route('login'));
        $this->delete('/conta/foto')->assertRedirect(route('login'));
    }
}
