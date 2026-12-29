<?php
// Cria ou apaga receitas de exemplo no livro do usuário de teste, para as capturas (só no banco de TESTES).
// Uso: scripts/dc.sh php ../scripts/receitas-de-teste.php criar|apagar
//      "criar livros" acrescenta o livro compartilhado "Família", para o seletor de livro.
//      "criar dono" acrescenta o livro "Domingo", do usuário de teste, com uma receita da Bia (passo 46).
//      "criar muitas" acrescenta 45 receitas mais antigas, para o "Ver mais" (C-115).
//      "criar readme" deixa só as duas receitas das telas do README, que é público (C-121). As fotos vêm de
//      pesquisa/privado/readme (farofa.png e sorvete.png), fora do Git; sem elas, fica a capa colorida.
//      "criar partes" acrescenta um pavê com partes e um mousse com o preparo incompleto (C-122 e C-123).
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
// As "fotos" são degradês gerados aqui, só para ver o tamanho e o corte das miniaturas.

require __DIR__ . '/../sistema/vendor/autoload.php';
$app = require __DIR__ . '/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Livro;
use App\Models\PedidoDeImportacao;
use App\Models\Receita;
use App\Models\User;
use App\Support\TextoDeBusca;
use Illuminate\Support\Facades\Storage;

if (app()->environment('production')) {
    exit("Recusado: este script só roda fora da produção.\n");
}

$usuario = User::where('email', 'teste@bombocado.local')->first();
if (! $usuario) {
    exit("Crie antes o usuário de teste: usuario-teste.php criar\n");
}

$livro = $usuario->livroPessoal;
$disco = Storage::disk('public');
$acao = $argv[1] ?? '';

// Apaga sempre as de exemplo antes (criar duas vezes não duplica).
Receita::withTrashed()->where('livro_id', $livro->id)->get()->each(function (Receita $receita) use ($disco) {
    $disco->delete(array_filter([$receita->foto, $receita->foto_miniatura]));
    $receita->forceDelete();
});

// Os pedidos do Compartilhar (capturar-compartilhar.mjs), com as fotos das páginas.
PedidoDeImportacao::where('user_id', $usuario->id)->get()->each(function (PedidoDeImportacao $pedido) {
    Storage::disk('local')->deleteDirectory(PedidoDeImportacao::PASTA . "/{$pedido->id}");
    $pedido->delete();
});

// Os livros compartilhados de exemplo também saem sempre (o "Domingo" é do capturar-membros.mjs).
Livro::whereIn('nome', ['Família (exemplo)', 'Domingo (exemplo)'])->get()->each(function (Livro $familia) {
    Receita::withTrashed()->where('livro_id', $familia->id)->get()->each->forceDelete();
    $familia->delete();
});

// A receita tirada do "Domingo" vai parar no livro pessoal da Bia de Exemplo.
$bia = User::where('email', 'bia@bombocado.local')->first();
if ($bia) {
    Receita::withTrashed()->where('livro_id', $bia->livroPessoal->id)->get()->each->forceDelete();
}

if ($acao === 'apagar') {
    exit("Receitas de exemplo apagadas.\n");
}
if ($acao !== 'criar') {
    exit("Uso: php ../scripts/receitas-de-teste.php criar|apagar\n");
}

if (($argv[2] ?? '') === 'readme') {
    $usuario->forceFill(['name' => 'Ana'])->save();
    foreach ([
        ['titulo' => 'Farofa salgada', 'tipos' => ['quente', 'salgado', 'acompanhamento'], 'tempo' => '10 min',
            'ingredientes' => "50 g de manteiga\n1 paio picado\n50 g de bacon\n1 tomate picado\n1 cebola pequena picada\n½ pimentão picado\n50 g de azeitonas fatiadas\nSalsinha\nFarinha de milho amarela\nSal",
            'passos' => "Doure o paio e o bacon na manteiga, no micro-ondas, por 4 minutos em potência alta.\nAcrescente os vegetais, as azeitonas e a salsinha, mexa e cozinhe por mais 3 minutos.\nPor fim, misture a farinha de milho e acerte o sal."],
        ['titulo' => 'Sorvete de limão', 'tipos' => ['gelado', 'sobremesa', 'doce'], 'porcoes' => '6 porções', 'tempo' => '4 h 10 min',
            'ingredientes' => "1 lata de leite condensado\n½ xícara (chá) de suco de limão\n1 colher (chá) de raspas de casca de limão\n1 pote de iogurte natural integral\nRaspas de limão para decorar",
            'passos' => "Bata tudo no liquidificador até virar um creme liso.\nPonha num pote tampado e deixe no freezer por umas 2 horas, até começar a firmar.\nMexa bem com uma colher e volte ao freezer por mais 2 horas.\nSirva em taças, com raspas de limão por cima."],
    ] as $n => $dados) {
        $receita = (new Receita)->forceFill(['livro_id' => $livro->id, 'autor_id' => $usuario->id, 'created_at' => now()->addSeconds($n)]);
        app(App\Acoes\SalvarReceita::class)->executar($receita, $dados);

        $original = __DIR__ . '/../pesquisa/privado/readme/' . ['farofa', 'sorvete'][$n] . '.png';
        if (is_file($original)) {
            $imagem = new Imagick($original);
            $imagem->setImageFormat('jpeg');
            $disco->put($foto = "receitas/{$receita->id}-exemplo.jpg", $imagem->getImageBlob());
            $imagem->cropThumbnailImage(240, 240);
            $disco->put($mini = "receitas/{$receita->id}-exemplo-mini.jpg", $imagem->getImageBlob());
            $receita->forceFill(['foto' => $foto, 'foto_miniatura' => $mini])->save();
        }
    }
    $usuario->favoritos()->attach($receita);
    exit("As duas receitas do README foram criadas.\n");
}

// título, tipos (o primeiro é o principal), cores do degradê da "foto" (null = sem foto), favorita, rascunho
$exemplos = [
    ['Pudim de maçã', ['sobremesa', 'doce'], null, false, false],
    ['Frango assado com batatas', ['assado', 'prato-principal', 'salgado'], ['#c8873a', '#f3d19c'], true, false],
    ['Chocolate quente cremoso', ['quente', 'bebida', 'doce'], ['#5a2d12', '#c07a4a'], false, false],
    ['Sorvete de manga', ['gelado', 'sobremesa'], null, false, false],
    ['Pão de queijo', ['assado', 'lanche', 'cafe-da-manha'], ['#f2c14e', '#fff1c4'], true, false],
    ['Receita do reels da Ana', [], null, false, true],
];

$momento = now()->subMinutes(count($exemplos));
foreach ($exemplos as [$titulo, $tipos, $cores, $favorita, $rascunho]) {
    $receita = new Receita(['titulo' => $titulo, 'porcoes' => '4 porções', 'tempo' => '40 min']);
    $receita->forceFill([
        'livro_id' => $livro->id,
        'autor_id' => $usuario->id,
        'situacao' => $rascunho ? Receita::RASCUNHO : Receita::PRONTA,
        'motivo_rascunho' => $rascunho ? 'Não consegui ler o link.' : null,
        'link_origem' => $rascunho ? 'https://www.instagram.com/reel/exemplo/' : null,
        'created_at' => $momento->addMinute()->copy(),
    ])->save();
    $receita->definirTipos($tipos);

    // O sorvete fica com 20 ingredientes, para ver a rolagem da tela da receita.
    $ingredientes = match ($titulo) {
        'Sorvete de manga' => array_map(fn (int $n) => "{$n} colheres (sopa) do ingrediente número {$n}", range(1, 20)),
        'Pudim de maçã' => ['1 xícara de açúcar', '2 maçãs', '3 ovos'], // com acento, para a busca
        default => ['2 xícaras de farinha', '1 colher de sal', '3 ovos'],
    };
    foreach ($ingredientes as $ordem => $texto) {
        $receita->ingredientes()->create(['ordem' => $ordem, 'texto' => $texto, 'nome_busca' => TextoDeBusca::normalizar($texto)]);
    }
    foreach (['Misture os ingredientes secos numa tigela.', 'Junte os líquidos e mexa só até incorporar.', 'Leve ao forno até dourar.'] as $ordem => $texto) {
        $receita->passos()->create(['ordem' => $ordem, 'texto' => $texto]);
    }

    if ($cores) {
        // A primeira usa a foto de amostra, se existir; as outras, o degradê.
        $amostra = __DIR__ . '/../docs/capturas/amostra-foto.jpg';
        $imagem = new Imagick;
        if ($titulo === 'Frango assado com batatas' && is_file($amostra)) {
            $imagem->readImage($amostra);
        } else {
            $imagem->newPseudoImage(1200, 900, "gradient:{$cores[0]}-{$cores[1]}");
        }
        $imagem->setImageFormat('jpeg');
        $foto = "receitas/{$receita->id}-exemplo.jpg";
        $disco->put($foto, $imagem->getImageBlob());
        $imagem->cropThumbnailImage(240, 240);
        $mini = "receitas/{$receita->id}-exemplo-mini.jpg";
        $disco->put($mini, $imagem->getImageBlob());
        $receita->forceFill(['foto' => $foto, 'foto_miniatura' => $mini])->save();
    }

    if ($favorita) {
        $usuario->favoritos()->attach($receita);
    }
}

if (($argv[2] ?? '') === 'livros') {
    // O dono é outra pessoa; o usuário de teste entra como membro.
    $dono = User::where('email', 'dono-familia@bombocado.local')->first()
        ?? app(App\Acoes\CriarConta::class)->executar('Dona da Família', 'dono-familia@bombocado.local', null);
    $familia = new Livro(['nome' => 'Família (exemplo)', 'e_pessoal' => false]);
    $familia->forceFill(['dono_id' => $dono->id])->save();
    $familia->membros()->attach($usuario);
    // Uma terceira pessoa, para a tela do livro (passo 45).
    $bia = User::where('email', 'bia@bombocado.local')->first()
        ?? app(App\Acoes\CriarConta::class)->executar('Bia de Exemplo', 'bia@bombocado.local', null);
    $familia->membros()->attach($bia);

    foreach ([['Lasanha da vó', 'cozido'], ['Farofa de domingo', 'acompanhamento']] as [$titulo, $tipo]) {
        $receita = new Receita(['titulo' => $titulo]);
        $receita->forceFill(['livro_id' => $familia->id, 'autor_id' => $dono->id])->save();
        $receita->definirTipos([$tipo]);
    }
    echo "Livro compartilhado \"Família (exemplo)\" criado.\n";
}

if (($argv[2] ?? '') === 'dono') {
    $bia ??= app(App\Acoes\CriarConta::class)->executar('Bia de Exemplo', 'bia@bombocado.local', null);
    $domingo = new Livro(['nome' => 'Domingo (exemplo)', 'e_pessoal' => false]);
    $domingo->forceFill(['dono_id' => $usuario->id])->save();
    $domingo->membros()->attach($bia);
    $receita = new Receita(['titulo' => 'Bolo de fubá da Bia', 'porcoes' => '8 porções', 'tempo' => '50 min']);
    $receita->forceFill(['livro_id' => $domingo->id, 'autor_id' => $bia->id])->save();
    $receita->definirTipos(['doce', 'assado']);
    $receita->ingredientes()->create(['ordem' => 0, 'texto' => '2 xícaras de fubá', 'nome_busca' => TextoDeBusca::normalizar('2 xícaras de fubá')]);
    echo "Livro \"Domingo (exemplo)\" criado, com uma receita da Bia.\n";
}

if (($argv[2] ?? '') === 'muitas') {
    foreach (range(1, 45) as $n) {
        (new Receita(['titulo' => sprintf('Receita antiga %02d', $n)]))
            ->forceFill(['livro_id' => $livro->id, 'autor_id' => $usuario->id, 'created_at' => now()->subDays($n)])->save();
    }
}

if (($argv[2] ?? '') === 'partes') {
    $comPartes = [
        ['Pavê de exemplo', false, "2 colheres de licor\n\nCreme:\n3 gemas\n1 caixinha de leite condensado\nMeia colher de sopa de amido de milho\n\nCobertura:\n3 claras\n6 colheres de sopa de açúcar\n1 lata de creme de leite", "Creme: leve tudo ao fogo baixo, mexendo até engrossar.\nCobertura: bata as claras com o açúcar e junte o creme de leite.\nMonte em camadas e gele por 4 horas."],
        ['Mousse de exemplo', true, "1 leite condensado (395 g)\n4 colheres de leite em pó\n\nGanache:\n200 g de chocolate meio amargo\n1 creme de leite (200 g)", 'Deixe na geladeira por no mínimo 4 horas e sirva.'],
    ];
    foreach ($comPartes as [$titulo, $incompleto, $ingredientes, $passos]) {
        $receita = (new Receita)->forceFill(['livro_id' => $livro->id, 'autor_id' => $usuario->id, 'preparo_incompleto' => $incompleto]);
        app(App\Acoes\SalvarReceita::class)->executar($receita, ['titulo' => $titulo, 'tipos' => ['sobremesa', 'doce', 'gelado'],
            'link_origem' => $incompleto ? 'https://www.instagram.com/reel/exemplo-mousse/' : null, ...compact('ingredientes', 'passos')]);
    }
}

echo count($exemplos) . " receitas de exemplo criadas no livro de teste@bombocado.local.\n";
