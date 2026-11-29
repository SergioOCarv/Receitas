<?php

namespace Tests\Feature\Contas;

use App\Acoes\CriarConta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriarContaTest extends TestCase
{
    use RefreshDatabase;

    private function criar(?string $senha = 'senha-bem-segura-1'): User
    {
        return app(CriarConta::class)->executar('Ana', 'ana@example.com', $senha);
    }

    public function test_cria_o_usuario_com_o_livro_pessoal_como_padrao(): void
    {
        $usuario = $this->criar()->fresh();

        $this->assertSame('Ana', $usuario->name);
        $this->assertCount(1, $usuario->livros);
        $livro = $usuario->livroPessoal;
        $this->assertSame('Meu livro', $livro->nome);
        $this->assertTrue($livro->e_pessoal);
        $this->assertTrue($livro->dono->is($usuario));
        $this->assertTrue($usuario->livroPadrao->is($livro));
    }

    public function test_conta_nova_nao_e_administradora_nem_bloqueada(): void
    {
        $usuario = $this->criar()->fresh();

        $this->assertFalse($usuario->e_admin);
        $this->assertFalse($usuario->estaBloqueado());
    }

    public function test_a_senha_informada_permite_entrar(): void
    {
        $this->criar('senha-bem-segura-1');

        $this->post('/login', ['email' => 'ana@example.com', 'password' => 'senha-bem-segura-1']);

        $this->assertAuthenticated();
    }

    public function test_o_email_e_guardado_em_minusculas(): void
    {
        $usuario = app(CriarConta::class)->executar('Ana', '  Ana@Example.COM ', null);

        $this->assertSame('ana@example.com', $usuario->email);
    }

    public function test_sem_senha_ninguem_entra_com_senha_vazia(): void
    {
        $usuario = $this->criar(null);

        $this->post('/login', ['email' => 'ana@example.com', 'password' => '']);

        $this->assertGuest();
        $this->assertNotEmpty($usuario->getAuthPassword());
    }

    public function test_campos_de_controle_nao_entram_por_formulario(): void
    {
        $usuario = new User;
        $usuario->fill(['name' => 'Intruso', 'e_admin' => true, 'bloqueado_em' => now(), 'livro_padrao_id' => 99, 'foto' => 'x.jpg']);

        $this->assertSame('Intruso', $usuario->name);
        $this->assertNull($usuario->e_admin);
        $this->assertNull($usuario->bloqueado_em);
        $this->assertNull($usuario->livro_padrao_id);
        $this->assertNull($usuario->foto);
    }
}
