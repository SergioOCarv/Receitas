<?php

// Um aviso de verdade (80% do limite) com gasto inventado, para testar o envio de ponta a ponta (só no banco de TESTES).
// Uso: scripts/dc.sh php ../scripts/avisos-de-teste.php criar|apagar
//      scripts/dc.sh php ../scripts/avisos-de-teste.php backup   (grava o aviso de backup parado, com uma cópia inventada)
// Depois do "criar": bash producao/enviar-avisos.sh <e-mail> sistema/storage/app/private/avisos <pasta temporária>
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Configuracao;
use App\Models\UsoDeIa;
use Illuminate\Support\Facades\DB;

if (app()->environment('production')) {
    exit("Recusado: este script só roda fora da produção.\n");
}

if (($argv[1] ?? '') === 'backup') {
    $pasta = sys_get_temp_dir().'/aviso-de-backup-'.getmypid();
    mkdir("{$pasta}/bombocado-".now('America/Sao_Paulo')->subHours(27)->format('Y-m-d').'-003000', recursive: true);
    config(['backup.pasta' => $pasta]);
    DB::table('avisos_enviados')->where('chave', 'like', 'backup-%')->delete();
    app(App\Avisos\AvisoDeBackup::class)->conferir();
    DB::table('avisos_enviados')->where('chave', 'like', 'backup-%')->delete();
    Illuminate\Support\Facades\File::deleteDirectory($pasta);
    exit("Pronto.\n");
}

UsoDeIa::where('modelo', 'aviso-de-teste')->delete();
DB::table('avisos_enviados')->where('chave', 'like', 'teto-%')->delete();

if (($argv[1] ?? '') === 'criar') {
    $limite = Configuracao::atual()->teto_mensal_microdolares;
    $falta = (int) ($limite * 0.81) - App\Consultas\ConsumoDeIa::doMes();
    if ($falta <= 0) {
        exit("O banco de testes já passou de 81% do limite: nada criado.\n");
    }
    UsoDeIa::create(['modelo' => 'aviso-de-teste', 'tokens_entrada' => 1, 'tokens_saida' => 1, 'custo_microdolares' => $falta]);
}
echo "Pronto.\n";
