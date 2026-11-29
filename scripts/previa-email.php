<?php

// Grava o HTML do e-mail de teste num arquivo, para ver e capturar sem enviar (passo 20).
// Rodar: scripts/dc.sh php ../scripts/previa-email.php
// Saída: docs/capturas/email-teste.html (fora do Git)

require __DIR__.'/../sistema/vendor/autoload.php';

$app = require __DIR__.'/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$mensagem = (new App\Notifications\EmailDeTesteNotification)->toMail(new stdClass);
$html = (string) $mensagem->render();

$saida = __DIR__.'/../docs/capturas/email-teste.html';
file_put_contents($saida, $html);
echo "Prévia gravada em docs/capturas/email-teste.html\n";
