<?php

// Envios do Compartilhar do usuário de teste, sem internet nem IA, para o capturar-rascunho.mjs (só no banco de TESTES).
// Uso: scripts/dc.sh php ../scripts/leituras-de-teste.php criar|terminar
//      criar: um rascunho cuja leitura falhou e um link ainda sendo lido. terminar: conclui o que estiver sendo lido.
// Antes: usuario-teste.php criar e receitas-de-teste.php criar (que também apaga o que este cria).
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Acoes\CriarReceitaDoPedido;
use App\Ia\ReceitaExtraida;
use App\Models\PedidoDeImportacao;
use App\Models\User;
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
} else {
    foreach (PedidoDeImportacao::where('user_id', $usuario->id)->whereIn('situacao', PedidoDeImportacao::EM_ANDAMENTO)->get() as $pedido) {
        $pedido->forceFill(['situacao' => 'lendo'])->save();
        $criar->pronta($pedido, ReceitaExtraida::daResposta([
            'eh_receita' => true, 'titulo' => 'Bolo de coco', 'descricao' => 'Bolo fofinho de coco.', 'porcoes' => '8 fatias', 'tempo' => '50 min',
            'ingredientes' => ['3 ovos', '1 coco ralado'], 'passos' => ['Bata tudo.', 'Asse por 40 minutos.'], 'tipos' => ['doce', 'assado'], 'idioma_original' => 'pt',
        ]), null);
    }
}
echo "Pronto.\n";
