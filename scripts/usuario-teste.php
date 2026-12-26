<?php
// Cria ou apaga o usuário de teste usado nas capturas de tela (só no banco de TESTES).
// Uso: scripts/dc.sh php ../scripts/usuario-teste.php criar|apagar
// Login do usuário: teste@bombocado.local / senha-de-teste-123
// (script em arquivo porque o wsl.exe apaga as $variáveis de comandos passados direto: ver LICOES.md)

require __DIR__ . '/../sistema/vendor/autoload.php';
$app = require __DIR__ . '/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (app()->environment('production')) {
    exit("Recusado: este script só roda fora da produção.\n");
}

$email = 'teste@bombocado.local';
$acao = $argv[1] ?? '';

if ($acao === 'criar') {
    $usuario = App\Models\User::where('email', $email)->first()
        ?? app(App\Acoes\CriarConta::class)->executar('Pessoa de Teste', $email, null);
    $usuario->forceFill(['password' => Illuminate\Support\Facades\Hash::make('senha-de-teste-123')])->save();
    echo "Usuário de teste pronto: {$email}\n";
} elseif ($acao === 'apagar') {
    // Receitas, depois livros: o banco não deixa apagar um livro com receitas,
    // nem um usuário que ainda é dono de um livro.
    if ($usuario = App\Models\User::where('email', $email)->first()) {
        $disco = Illuminate\Support\Facades\Storage::disk('public');
        App\Models\Receita::withTrashed()->whereIn('livro_id', $usuario->livros()->select('id'))->get()
            ->each(function ($receita) use ($disco) {
                $disco->delete(array_filter([$receita->foto, $receita->foto_miniatura]));
                $receita->forceDelete();
            });
        // As fotos de páginas enviadas; os pedidos o banco apaga junto com o usuário.
        $pedidos = App\Models\PedidoDeImportacao::where('user_id', $usuario->id)->pluck('id');
        Illuminate\Support\Facades\Storage::disk('local')->delete(App\Models\PaginaDoPedido::whereIn('pedido_id', $pedidos)->pluck('arquivo')->all());
        $usuario->livros()->delete();
        if ($usuario->foto) {
            Illuminate\Support\Facades\Storage::disk('public')->delete($usuario->foto);
        }
        $usuario->delete();
    }
    echo "Usuário de teste apagado.\n";
} else {
    echo "Uso: php ../scripts/usuario-teste.php criar|apagar\n";
}
