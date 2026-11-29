<?php

namespace Tests\Feature\Contas;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CriarAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_cria_um_administrador_com_livro_pessoal(): void
    {
        $this->artisan('bombocado:criar-admin', ['email' => 'chefe@example.com', 'nome' => 'Chefe'])
            ->expectsOutputToContain('Esqueci a senha')
            ->assertSuccessful();

        $admin = User::where('email', 'chefe@example.com')->firstOrFail();
        $this->assertTrue($admin->e_admin);
        $this->assertNotNull($admin->livroPessoal);
    }

    public function test_recusa_email_que_ja_tem_conta(): void
    {
        $existente = User::factory()->create(['email' => 'chefe@example.com']);

        $this->artisan('bombocado:criar-admin', ['email' => 'Chefe@Example.com', 'nome' => 'Outro'])
            ->assertFailed();

        $this->assertSame(1, User::count());
        $this->assertFalse($existente->fresh()->e_admin);
    }

    public function test_recusa_email_invalido(): void
    {
        $this->artisan('bombocado:criar-admin', ['email' => 'nao-e-email', 'nome' => 'Chefe'])
            ->assertFailed();

        $this->assertSame(0, User::count());
    }
}
