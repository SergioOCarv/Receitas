<?php

// Pessoas, consumo, um convite e uma indicação inventados para o capturar-administracao.mjs e o capturar-indicar.mjs (só no banco de TESTES).
// Uso: scripts/dc.sh php ../scripts/administracao-de-teste.php criar|apagar
// O "criar" faz do usuário de teste um administrador (antes: usuario-teste.php criar).
require __DIR__.'/../sistema/vendor/autoload.php';
(require __DIR__.'/../sistema/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Convite;
use App\Models\Indicacao;
use App\Models\UsoDeIa;
use App\Models\User;
use Illuminate\Support\Str;

if (app()->environment('production')) {
    exit("Recusado: este script só roda fora da produção.\n");
}
$contas = ['Ana Beatriz (exemplo)' => 42, 'Bruno (exemplo)' => 118, 'Carla (exemplo)' => 0];
$email = fn (string $nome) => Str::slug($nome).'@admin.bombocado.local';

// Refaz do zero: os exemplos anteriores saem antes.
UsoDeIa::where('modelo', 'exemplo')->delete();
App\Models\SaldoDeIa::query()->delete(); // no banco de testes, só este script e a captura informam saldo
foreach (Indicacao::where('email', 'like', '%@admin.bombocado.local')->pluck('id') as $id) {
    Illuminate\Support\Facades\Storage::disk('local')->delete("avisos/indicacao-{$id}.txt");
    Indicacao::whereKey($id)->delete();
}
Convite::where('email', 'like', '%@admin.bombocado.local')->delete();
User::where('email', 'like', '%@admin.bombocado.local')->get()->each(fn (User $pessoa) => app(App\Acoes\ExcluirConta::class)->executar($pessoa));

if (($argv[1] ?? '') === 'criar') {
    $chefe = User::where('email', 'teste@bombocado.local')->firstOrFail();
    $chefe->forceFill(['e_admin' => true])->save();
    foreach ($contas as $nome => $leituras) {
        $pessoa = app(App\Acoes\CriarConta::class)->executar($nome, $email($nome), null);
        for ($n = 0; $n < $leituras; $n++) {
            UsoDeIa::create(['user_id' => $pessoa->id, 'leitura' => (string) Str::uuid(), 'modelo' => 'exemplo', 'tokens_entrada' => 3000, 'tokens_saida' => 1200, 'custo_microdolares' => 3800]);
        }
    }
    Convite::factory()->create(['nome' => 'Davi (exemplo)', 'email' => 'davi@admin.bombocado.local', 'convidado_por_id' => $chefe->id]);
}
if (($argv[1] ?? '') === 'criar') {
    Indicacao::factory()->for(User::where('email', $email('Bruno (exemplo)'))->sole(), 'indicadoPor')
        ->create(['nome' => 'Fábio (exemplo)', 'email' => 'fabio.oliveira.de.sobrenome.comprido@admin.bombocado.local']);
}
echo "Pronto.\n";
