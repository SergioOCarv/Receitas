<?php
// Dados para a captura da tela de convites (só no banco de TESTES, sem enviar e-mail).
// Uso: scripts/dc.sh php ../scripts/convites-de-teste.php criar|apagar
// "criar" torna o usuário de teste administrador e grava um convite pendente e um vencido.
// Precisa do usuário de teste: usuario-teste.php criar.

require __DIR__.'/../sistema/vendor/autoload.php';
$app = require __DIR__.'/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (app()->environment('production')) {
    exit("Recusado: este script só roda fora da produção.\n");
}

$acao = $argv[1] ?? '';
$usuario = App\Models\User::where('email', 'teste@bombocado.local')->first();
$exemplos = ['maria@exemplo.com', 'joao@exemplo.com'];

if (! $usuario) {
    exit("Crie antes o usuário de teste: usuario-teste.php criar\n");
}

if ($acao === 'criar') {
    $usuario->forceFill(['e_admin' => true])->save();
    App\Models\Convite::whereIn('email', $exemplos)->delete();

    foreach ([['Maria Oliveira', $exemplos[0], 6, 0], ['João Pereira', $exemplos[1], -3, 10]] as [$nome, $email, $dias, $criadoHa]) {
        $convite = new App\Models\Convite([
            'nome' => $nome,
            'email' => $email,
            'token_hash' => App\Models\Convite::hashDo(Illuminate\Support\Str::random(64)),
            'convidado_por_id' => $usuario->id,
            'expira_em' => now()->addDays($dias),
        ]);
        $convite->created_at = now()->subDays($criadoHa);
        $convite->save();
    }
    echo "Convites de exemplo prontos.\n";
} elseif ($acao === 'apagar') {
    App\Models\Convite::whereIn('email', $exemplos)->delete();
    echo "Convites de exemplo apagados.\n";
} else {
    echo "Uso: php ../scripts/convites-de-teste.php criar|apagar\n";
}
