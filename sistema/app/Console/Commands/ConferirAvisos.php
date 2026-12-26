<?php

namespace App\Console\Commands;

use App\Avisos\AvisosDeIa;
use Illuminate\Console\Command;

class ConferirAvisos extends Command
{
    protected $signature = 'bombocado:conferir-avisos';

    protected $description = 'Grava na caixa de avisos o que o administrador precisa saber (limite, saldo e chave da IA)';

    public function handle(AvisosDeIa $avisos): int
    {
        $avisos->conferir();

        return self::SUCCESS;
    }
}
