<?php
// Dados para as capturas das telas de convite (só no banco de TESTES, sem enviar e-mail).
// Uso: scripts/dc.sh php ../scripts/convites-de-teste.php criar|link|apagar
// "criar" torna o usuário de teste administrador e grava um convite pendente e um vencido.
// "link" grava um convite pendente com link conhecido, para capturar o aceite (capturar-convite.mjs).
// "criar" e "link" precisam do usuário de teste: usuario-teste.php criar.

require __DIR__.'/../sistema/vendor/autoload.php';
$app = require __DIR__.'/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (app()->environment('production')) {
    exit("Recusado: este script só roda fora da produção.\n");
}

$acao = $argv[1] ?? '';
$usuario = App\Models\User::where('email', 'teste@bombocado.local')->first();
$exemplos = ['maria@exemplo.com', 'joao@exemplo.com'];
$convidado = 'ana@exemplo.com';

if (! $usuario && $acao !== 'apagar') {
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
} elseif ($acao === 'link') {
    App\Models\Convite::where('email', $convidado)->delete();
    App\Models\Convite::create([
        'nome' => 'Ana',
        'email' => $convidado,
        'token_hash' => App\Models\Convite::hashDo('link-de-teste-das-capturas'),
        'convidado_por_id' => $usuario->id,
        'expira_em' => now()->addDays(7),
    ]);
    echo "Link de teste pronto: /convite/link-de-teste-das-capturas\n";
} elseif ($acao === 'apagar') {
    App\Models\Convite::whereIn('email', [...$exemplos, $convidado])->delete();
    // A conta criada pelo aceite de teste (os livros saem primeiro).
    if ($aceito = App\Models\User::where('email', $convidado)->first()) {
        $aceito->livros()->delete();
        $aceito->delete();
    }
    echo "Dados de exemplo apagados.\n";
} else {
    echo "Uso: php ../scripts/convites-de-teste.php criar|link|apagar\n";
}
