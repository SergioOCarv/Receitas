<?php

namespace Tests\Feature;

use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

// E-mail do Bom Bocado (passo 20). Usa o mailer "array" de verdade (sem Mail::fake),
// para o evento MessageSending rodar como no envio real.
class EmailTest extends TestCase
{
    private function enviados(): array
    {
        /** @var ArrayTransport $transporte */
        $transporte = Mail::mailer()->getSymfonyTransport();

        return array_map(fn ($m) => $m->getOriginalMessage(), $transporte->messages()->all());
    }

    private function enviarUm(): Email
    {
        Mail::raw('Corpo', fn ($m) => $m->to('alguem@exemplo.com')->subject('Assunto'));

        return $this->enviados()[0];
    }

    public function test_fora_da_producao_o_assunto_avisa_que_e_teste(): void
    {
        $this->assertSame('Assunto - teste do docker', $this->enviarUm()->getSubject());
    }

    public function test_na_producao_o_assunto_fica_como_esta(): void
    {
        $this->app['env'] = 'production';

        $this->assertSame('Assunto', $this->enviarUm()->getSubject());
    }

    public function test_o_comando_manda_um_email_para_o_endereco_pedido(): void
    {
        $this->artisan('bombocado:email-teste', ['para' => 'sergio@exemplo.com'])
            ->expectsOutputToContain('E-mail enviado para sergio@exemplo.com')
            ->assertSuccessful();

        $enviados = $this->enviados();
        $this->assertCount(1, $enviados);
        $this->assertSame('sergio@exemplo.com', $enviados[0]->getTo()[0]->getAddress());
        $this->assertSame('Teste de e-mail do Bom Bocado - teste do docker', $enviados[0]->getSubject());

        $html = $enviados[0]->getHtmlBody();
        $this->assertStringContainsString('Bom Bocado', $html);
        $this->assertStringContainsString('#ff6b2c', $html);
        $this->assertStringNotContainsString('Laravel', $html);
        $this->assertStringNotContainsString('Regards', $html);
    }

    public function test_o_comando_recusa_endereco_invalido(): void
    {
        $this->artisan('bombocado:email-teste', ['para' => 'nao-e-email'])
            ->expectsOutputToContain('E-mail inválido')
            ->assertFailed();

        $this->assertCount(0, $this->enviados());
    }
}
