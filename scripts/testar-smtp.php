<?php

// Testa o login no servidor de e-mail do .env, sem enviar nada (passo 19).
// Rodar: scripts/dc.sh php ../scripts/testar-smtp.php
// Mostra só "ok" ou a mensagem de erro do servidor; nunca o usuário nem a senha.

require __DIR__.'/../sistema/vendor/autoload.php';

$app = require __DIR__.'/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $transporte = Illuminate\Support\Facades\Mail::mailer()->getSymfonyTransport();
    $transporte->start();
    $transporte->stop();
    echo "Login no servidor de e-mail: ok\n";
} catch (Throwable $erro) {
    $mensagem = $erro->getMessage();
    foreach (['password', 'username'] as $campo) {
        $valor = (string) config("mail.mailers.smtp.$campo");
        if ($valor !== '') {
            $mensagem = str_replace($valor, '***', $mensagem);
        }
    }
    echo 'Login no servidor de e-mail: FALHOU - '.get_class($erro).': '.$mensagem."\n";
    exit(1);
}
