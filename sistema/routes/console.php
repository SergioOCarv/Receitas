<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tira de vez as receitas com mais de 30 dias na lixeira (P47). Na produção, o contêiner
// `agendador` roda o `schedule:work`.
Schedule::command('model:prune')->daily();

// Envios do Compartilhar guardados ou parados no meio (passo 56).
Schedule::command('bombocado:retomar-importacoes')->everyTenMinutes();

// Limite, saldo e chave da IA (passo 63). Quem envia o e-mail é a tarefa do notebook.
Schedule::command('bombocado:conferir-avisos')->everyTenMinutes();
