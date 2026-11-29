<?php

// Grava o HTML de um e-mail do app num arquivo, para ver e capturar sem enviar.
// Rodar: scripts/dc.sh php ../scripts/previa-email.php [teste|convite]
// Saída: docs/capturas/email-<qual>.html (fora do Git)

require __DIR__.'/../sistema/vendor/autoload.php';

$app = require __DIR__.'/../sistema/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$qual = $argv[1] ?? 'teste';

$notificacao = match ($qual) {
    'teste' => new App\Notifications\EmailDeTesteNotification,
    'convite' => new App\Notifications\ConviteNotification('exemplo-de-link', 'Maria', 'Sergio'),
    default => exit("Uso: php ../scripts/previa-email.php [teste|convite]\n"),
};

$html = (string) $notificacao->toMail(new stdClass)->render();

file_put_contents(__DIR__."/../docs/capturas/email-{$qual}.html", $html);
echo "Prévia gravada em docs/capturas/email-{$qual}.html\n";
