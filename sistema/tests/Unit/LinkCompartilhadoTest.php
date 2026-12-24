<?php

namespace Tests\Unit;

use App\Support\LinkCompartilhado;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Achar e limpar o link do Compartilhar (passo 50). */
class LinkCompartilhadoTest extends TestCase
{
    /** @return array<string, array{string, ?string}> */
    public static function textos(): array
    {
        return [
            'no meio do texto com emoji' => ['Olha essa receita 😋 https://www.instagram.com/reel/abc/?igsh=xyz== muito boa!', 'https://www.instagram.com/reel/abc/'],
            'com ponto no fim da frase' => ['Veja https://site.com.br/bolo.', 'https://site.com.br/bolo'],
            'entre parênteses' => ['Bolo (https://site.com.br/bolo)', 'https://site.com.br/bolo'],
            'com parênteses no próprio link' => ['https://pt.wikipedia.org/wiki/Bolo_(doce)', 'https://pt.wikipedia.org/wiki/Bolo_(doce)'],
            'o primeiro de dois' => ['https://a.com/1 https://b.com/2', 'https://a.com/1'],
            'maiúsculas no começo' => ['HTTPS://Site.com.br/Bolo', 'https://site.com.br/Bolo'],
            'com porta' => ['http://site.com.br:8080/bolo', 'http://site.com.br:8080/bolo'],
            'sem link' => ['Bolo de cenoura da vovó', null],
            'javascript' => ['javascript:alert(1)', null],
            'arquivo do celular' => ['file:///etc/passwd', null],
            'com usuário e senha' => ['https://banco.com@golpe.com/x', null],
            'só o começo' => ['https://', null],
            'vazio' => ['', null],
        ];
    }

    #[DataProvider('textos')]
    public function test_acha_o_link_no_texto(string $texto, ?string $esperado): void
    {
        $this->assertSame($esperado, LinkCompartilhado::extrair($texto));
    }

    public function test_procura_nos_campos_na_ordem_dada(): void
    {
        $this->assertSame('https://a.com/1', LinkCompartilhado::extrair(null, 'Bolo', 'https://a.com/1'));
    }

    public function test_link_comprido_demais_e_recusado(): void
    {
        $this->assertNull(LinkCompartilhado::extrair('https://a.com/'.str_repeat('x', 2048)));
    }

    public function test_texto_feito_para_travar_e_recusado_na_hora(): void
    {
        $inicio = microtime(true);

        $this->assertNull(LinkCompartilhado::extrair('https://a.com/'.str_repeat(')', 100_000)));
        $this->assertLessThan(0.5, microtime(true) - $inicio);
    }

    /** @return array<string, array{string}> */
    public static function rastreios(): array
    {
        return array_map(fn (string $p) => [$p], array_combine(
            $p = ['igsh', 'igshid', 'utm_source', 'utm_campaign', 'gclid', 'gbraid', 'wbraid', 'gad_source', 'gclsrc', 'fbclid', 'srsltid', 'UTM_Medium'],
            $p,
        ));
    }

    #[DataProvider('rastreios')]
    public function test_tira_o_rastreio_e_mantem_o_que_identifica_a_pagina(string $parametro): void
    {
        $this->assertSame(
            'https://site.com.br/receita?id=7&nome=p%C3%A3o',
            LinkCompartilhado::extrair("https://site.com.br/receita?id=7&{$parametro}=abc&nome=p%C3%A3o#comentarios"),
        );
    }

    /** @return array<string, array{string}> */
    public static function formasDoYoutube(): array
    {
        return [
            'curto' => ['https://youtu.be/T1wIU_EYhS4?si=abc'],
            'short' => ['https://youtube.com/shorts/T1wIU_EYhS4?si=abc'],
            'celular' => ['https://m.youtube.com/watch?app=desktop&v=T1wIU_EYhS4&t=10s'],
            'comum' => ['https://www.youtube.com/watch?v=T1wIU_EYhS4'],
        ];
    }

    #[DataProvider('formasDoYoutube')]
    public function test_iguala_as_formas_do_youtube(string $link): void
    {
        $this->assertSame('https://www.youtube.com/watch?v=T1wIU_EYhS4', LinkCompartilhado::extrair($link));
    }

    public function test_a_chave_ignora_o_que_nao_muda_a_pagina(): void
    {
        $chave = LinkCompartilhado::chave('https://www.site.com.br/bolo/');

        $this->assertSame($chave, LinkCompartilhado::chave('http://site.com.br/bolo?utm_source=x'));
        $this->assertNotSame($chave, LinkCompartilhado::chave('https://site.com.br/Bolo'));
        $this->assertNull(LinkCompartilhado::chave('caderno da vovó'));
    }
}
