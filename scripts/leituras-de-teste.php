<?php

// Envios do Compartilhar do usuário de teste, sem internet nem IA, para o capturar-rascunho.mjs (só no banco de TESTES).
// Uso: scripts/dc.sh php ../scripts/leituras-de-teste.php criar|terminar|cursiva|cursiva-lida|limites
//      criar: um rascunho cuja leitura falhou e um link ainda sendo lido. terminar: conclui o que estiver sendo lido,
//      links e fotos (as fotos são mandadas pela tela: ver capturar-conferir.mjs).
//      cursiva: como terminar, mas a foto é de uma receita manuscrita (ver capturar-letra-cursiva.mjs).
//      cursiva-lida: a manuscrita que a IA conseguiu ler (C-128).
//      limites: dois rascunhos, um parado pela cota do dia e outro pelo teto do mês; mostra os endereços.
// Antes: usuario-teste.php criar e receitas-de-teste.php criar (que também apaga o que este cria).
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Acoes\CriarReceitaDoPedido;
use App\Ia\ReceitaExtraida;
use App\Models\PedidoDeImportacao;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

if (app()->environment('production')) {
    exit("Recusado: este script só roda fora da produção.\n");
}
$usuario = User::where('email', 'teste@bombocado.local')->firstOrFail();
$criar = app(CriarReceitaDoPedido::class);

if (($argv[1] ?? '') === 'criar') {
    foreach (['falhou', 'lendo'] as $n) {
        $pedido = PedidoDeImportacao::forceCreate([
            'user_id' => $usuario->id, 'livro_id' => $usuario->livroPessoal->id, 'origem' => 'link', 'situacao' => 'lendo',
            'link' => "https://www.instagram.com/reel/{$n}/", 'envio' => (string) Str::uuid(),
        ]);
        if ($n === 'falhou') {
            $criar->rascunho($pedido, 'O Instagram pediu login para mostrar o post.');
        }
    }
} elseif (($argv[1] ?? '') === 'limites') {
    $limites = App\Models\Configuracao::atual();
    foreach (['cota', 'teto'] as $qual) {
        $pedido = PedidoDeImportacao::forceCreate([
            'user_id' => $usuario->id, 'livro_id' => $usuario->livroPessoal->id, 'origem' => 'link', 'situacao' => 'recebido',
            'link' => "https://www.instagram.com/reel/{$qual}/", 'envio' => (string) Str::uuid(),
        ]);
        // O limite estoura só durante este trabalho, que nem chega a abrir o link.
        $chave = App\Ia\Limites::chaveDoDia($usuario);
        $uso = null;
        if ($qual === 'cota') {
            RateLimiter::increment($chave, 86_400, $limites->cota_diaria);
        } else {
            $uso = App\Models\UsoDeIa::create(['modelo' => 'teste', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => $limites->teto_mensal_microdolares]);
        }
        try {
            app()->call([new App\Jobs\LerPedido($pedido->id), 'handle']);
        } finally {
            $uso?->delete();
            RateLimiter::clear($chave);
        }
        echo "{$qual}: receitas/{$pedido->receita->id}\n";
    }
} else {
    foreach (PedidoDeImportacao::where('user_id', $usuario->id)->whereIn('situacao', PedidoDeImportacao::EM_ANDAMENTO)->get() as $pedido) {
        $pedido->forceFill(['situacao' => 'lendo'])->save();
        if ($pedido->origem === 'foto') {
            $pedido->paginas->each(fn ($pagina) => app(App\Acoes\PrepararPagina::class)->executar($pagina));
            if (($argv[1] ?? '') === 'cursiva-lida') {
                $criar->dasFotos($pedido, App\Ia\LeituraDePaginas::daResposta(['situacao' => 'ok', 'explicacao' => '', 'receitas' => [[
                    'titulo' => 'Bolo da Lúcia', 'titulo_deduzido' => false, 'descricao' => 'Bolo simples de fubá.', 'porcoes' => '', 'tempo' => '40 min',
                    'ingredientes' => ['3 ovos', '2 xícaras de fubá', '1 xícara de açúcar', '½ xícara de óleo', '1 copo de leite', 'fermento'],
                    'passos' => ['Bater tudo.', 'Juntar o fermento e assar por 40 minutos.'],
                    'tipos' => ['doce', 'assado'], 'idioma_original' => 'pt', 'trechos_duvidosos' => ['½ xícara de óleo'],
                ]]], manuscrita: true));

                continue;
            }
            if (($argv[1] ?? '') === 'cursiva') {
                $criar->dasFotos($pedido, App\Ia\LeituraDePaginas::daResposta(['situacao' => 'manuscrita', 'explicacao' => 'Você já usou as 10 leituras de letra cursiva deste mês. Dá para guardar só a foto agora ou ler de novo a partir do dia 1º.', 'receitas' => []]));

                continue;
            }
            $criar->dasFotos($pedido, App\Ia\LeituraDePaginas::daResposta(['situacao' => 'ok', 'explicacao' => '', 'receitas' => [[
                'titulo' => 'Bolo de fubá', 'titulo_deduzido' => true, 'descricao' => 'Bolo simples de fubá.', 'porcoes' => '10 fatias', 'tempo' => '50 min',
                'ingredientes' => ['3 ovos', '2 xícaras de fubá', '1 xícara de açúcar', '½ xícara de óleo', '1 copo de leite'],
                'passos' => ['Bata tudo no liquidificador.', 'Junte o fermento e asse em forno médio por 40 minutos.'],
                'tipos' => ['doce', 'assado'], 'idioma_original' => 'pt', 'trechos_duvidosos' => ['½ xícara de óleo'],
            ]]]));

            continue;
        }
        $criar->pronta($pedido, ReceitaExtraida::daResposta([
            'eh_receita' => true, 'titulo' => 'Bolo de coco', 'descricao' => 'Bolo fofinho de coco.', 'porcoes' => '8 fatias', 'tempo' => '50 min',
            'ingredientes' => ['3 ovos', '1 coco ralado'], 'passos' => ['Bata tudo.', 'Asse por 40 minutos.'], 'tipos' => ['doce', 'assado'], 'idioma_original' => 'pt', 'preparo_incompleto' => false,
        ]), null);
    }
}
echo "Pronto.\n";
