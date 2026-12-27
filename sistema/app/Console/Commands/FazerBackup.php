<?php

namespace App\Console\Commands;

use App\Operacao\Backup;
use Illuminate\Console\Command;
use RuntimeException;

class FazerBackup extends Command
{
    protected $signature = 'bombocado:backup {--diario : Não faz nada se já houver uma cópia de hoje}';

    protected $description = 'Copia o banco e as fotos para a pasta de backup e apaga as cópias com mais de 30 dias';

    public function handle(Backup $backup): int
    {
        try {
            if ($this->option('diario') && $backup->jaFezHoje()) {
                return self::SUCCESS;
            }
            $this->info('Backup criado: '.$backup->fazer());
        } catch (RuntimeException $erro) {
            report($erro);
            $this->error('O backup falhou. '.$erro->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
