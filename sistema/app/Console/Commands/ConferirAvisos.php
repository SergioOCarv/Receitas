<?php

namespace App\Console\Commands;

use App\Avisos\AvisoDeBackup;
use App\Avisos\AvisosDeIa;
use Illuminate\Console\Command;

class ConferirAvisos extends Command
{
    protected $signature = 'bombocado:conferir-avisos';

    protected $description = 'Grava na caixa de avisos o que o administrador precisa saber (limite, saldo e chave da IA, e backup parado)';

    public function handle(AvisosDeIa $daIa, AvisoDeBackup $doBackup): int
    {
        $daIa->conferir();
        $doBackup->conferir();

        return self::SUCCESS;
    }
}
