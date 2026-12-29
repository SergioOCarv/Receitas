<?php

namespace Tests\Feature\Contas;

use App\Acoes\CriarConta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Perguntas frequentes (passo 73a, design 5.13). As respostas ficam em resources/textos/perguntas-frequentes.md. */
class PerguntasFrequentesTest extends TestCase
{
    use RefreshDatabase;

    public function test_mostra_as_17_perguntas_na_ordem_com_as_respostas_em_paragrafos(): void
    {
        $ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');

        $this->actingAs($ana)->get('/conta/perguntas')->assertOk()->assertInertia(fn (Assert $pagina) => $pagina
            ->component('conta/Perguntas')
            ->has('perguntas', 17)
            ->where('perguntas.0.pergunta', 'Como adiciono uma receita do Instagram, do YouTube ou de um site?')
            ->has('perguntas.0.resposta', 2)
            ->where('perguntas.0.resposta.1', 'Para uma receita de revista ou livro, toque no "+" e em "Fotografar receita".')
            ->where('perguntas.16.pergunta', 'Não vou usar mais. Como excluo minha conta?')
            ->where('perguntas', fn ($perguntas) => $perguntas->every(fn ($item) => count($item['resposta']) > 0)
                && ! str_contains(json_encode($perguntas), '<!--')));
    }

    public function test_so_a_resposta_do_convite_tem_o_botao_indicar(): void
    {
        $ana = app(CriarConta::class)->executar('Ana', 'ana@example.com', 'senha-bem-segura-1');

        $this->actingAs($ana)->get('/conta/perguntas')->assertInertia(fn (Assert $pagina) => $pagina
            ->where('perguntas', fn ($perguntas) => $perguntas->where('indicar', true)->pluck('pergunta')->all()
                === ['Como posso convidar alguém para usar o app?'])
            ->has('perguntas.9.resposta', 1));
    }

    public function test_quem_nao_entrou_vai_para_o_login(): void
    {
        $this->get('/conta/perguntas')->assertRedirect('/login');
    }
}
