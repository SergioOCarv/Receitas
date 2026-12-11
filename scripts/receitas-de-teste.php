<?php
// Cria ou apaga receitas de exemplo no livro do usuário de teste, para as capturas (só no banco de TESTES).
// Uso: scripts/dc.sh php ../scripts/receitas-de-teste.php criar|apagar
// Antes: scripts/dc.sh php ../scripts/usuario-teste.php criar
// As "fotos" são degradês gerados aqui, só para ver o tamanho e o corte das miniaturas.

require __DIR__ . '/../sistema/vendor/autoload.php';
$app = require __DIR__ . '/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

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

if ($acao === 'apagar') {
    exit("Receitas de exemplo apagadas.\n");
}
if ($acao !== 'criar') {
    exit("Uso: php ../scripts/receitas-de-teste.php criar|apagar\n");
}

// título, tipos (o primeiro é o principal), cores do degradê da "foto" (null = sem foto), favorita, rascunho
$exemplos = [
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

    foreach (['2 xícaras de farinha', '1 colher de sal'] as $ordem => $texto) {
        $receita->ingredientes()->create(['ordem' => $ordem, 'texto' => $texto, 'nome_busca' => TextoDeBusca::normalizar($texto)]);
    }

    if ($cores) {
        $imagem = new Imagick;
        $imagem->newPseudoImage(240, 240, "gradient:{$cores[0]}-{$cores[1]}");
        $imagem->setImageFormat('jpeg');
        $mini = "receitas/{$receita->id}-exemplo-mini.jpg";
        $disco->put($mini, $imagem->getImageBlob());
        $receita->forceFill(['foto_miniatura' => $mini])->save();
    }

    if ($favorita) {
        $usuario->favoritos()->attach($receita);
    }
}

echo count($exemplos) . " receitas de exemplo criadas no livro de teste@bombocado.local.\n";
