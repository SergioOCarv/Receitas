<?php

namespace Tests\Feature;

use App\Operacao\Backup;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Backup diário (passo 70). Só o mariadb-dump é de mentira: a suíte roda em SQLite. */
class BackupTest extends TestCase
{
    private const FIM = "-- Dump completed on 2026-12-26\n";

    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pasta = sys_get_temp_dir().'/backup-teste-'.Str::random(8);
        File::makeDirectory($this->pasta);
        config(['backup.pasta' => $this->pasta]);
        Storage::fake('public');
        Storage::fake('local');
        $this->travelTo('2026-12-26 12:00:00');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pasta);
        parent::tearDown();
    }

    private function dump(string $conteudo = "CREATE TABLE receitas;\n".self::FIM, int $codigo = 0): void
    {
        Process::fake(['*mariadb-dump*' => function ($processo) use ($conteudo, $codigo) {
            $destino = Str::after(collect($processo->command)->first(fn ($parte) => str_starts_with($parte, '--result-file=')), '=');
            file_put_contents($destino, $conteudo);

            return Process::result(errorOutput: $codigo ? 'sem acesso ao banco' : '', exitCode: $codigo);
        }]);
    }

    /** @return list<string> */
    private function copias(): array
    {
        return array_map(basename(...), File::directories($this->pasta));
    }

    private function copiaAntiga(string $nome): void
    {
        File::makeDirectory("{$this->pasta}/{$nome}");
        File::put("{$this->pasta}/{$nome}/banco.sql.gz", 'x');
    }

    public function test_guarda_o_banco_as_fotos_e_as_paginas(): void
    {
        $this->dump();
        Storage::disk('public')->put('receitas/bolo.jpg', 'foto do bolo');
        Storage::disk('local')->put('paginas/1/a.jpg', 'pagina');

        $this->artisan('bombocado:backup')->assertSuccessful();

        $this->assertSame(['bombocado-2026-12-26-090000'], $this->copias()); // hora de Brasília
        $copia = "{$this->pasta}/bombocado-2026-12-26-090000";
        $this->assertStringContainsString('CREATE TABLE receitas', gzdecode(File::get("{$copia}/banco.sql.gz")));
        $this->assertFileDoesNotExist("{$copia}/banco.sql");

        File::makeDirectory("{$this->pasta}/fora");
        exec('tar -xzf '.escapeshellarg("{$copia}/fotos.tar.gz").' -C '.escapeshellarg("{$this->pasta}/fora"));
        $this->assertSame('foto do bolo', File::get("{$this->pasta}/fora/receitas/bolo.jpg"));
        exec('tar -xzf '.escapeshellarg("{$copia}/paginas.tar.gz").' -C '.escapeshellarg("{$this->pasta}/fora"));
        $this->assertSame('pagina', File::get("{$this->pasta}/fora/1/a.jpg"));
    }

    public function test_dump_com_erro_ou_cortado_no_meio_nao_vira_copia_nem_apaga_as_antigas(): void
    {
        $this->copiaAntiga('bombocado-2026-10-01-003000');

        foreach ([['parte'.self::FIM, 2], ["CREATE TABLE rec", 0]] as [$conteudo, $codigo]) {
            $this->dump($conteudo, $codigo);
            $this->artisan('bombocado:backup')->assertFailed();
            $this->assertSame(['bombocado-2026-10-01-003000'], $this->copias());
            $this->assertCount(1, scandir($this->pasta) ? array_diff(scandir($this->pasta), ['.', '..']) : []);
        }
    }

    public function test_apaga_so_as_copias_com_mais_de_30_dias(): void
    {
        $this->dump();
        for ($dia = 1; $dia <= Backup::SEMPRE_FICAM; $dia++) {
            $this->copiaAntiga(sprintf('bombocado-2026-12-%02d-003000', $dia));
        }
        $this->copiaAntiga('bombocado-2026-11-20-003000');
        $this->copiaAntiga('bombocado-2026-11-28-003000');
        $this->copiaAntiga('outra-coisa');

        $this->artisan('bombocado:backup')->assertSuccessful();

        $this->assertNotContains('bombocado-2026-11-20-003000', $this->copias());
        $this->assertContains('bombocado-2026-11-28-003000', $this->copias());
        $this->assertContains('outra-coisa', $this->copias());
    }

    public function test_depois_de_muito_tempo_parado_as_ultimas_copias_ficam(): void
    {
        $this->dump();
        foreach (range(1, 9) as $dia) {
            $this->copiaAntiga("bombocado-2026-10-0{$dia}-003000");
        }

        $this->artisan('bombocado:backup')->assertSuccessful();

        $this->assertCount(Backup::SEMPRE_FICAM, $this->copias());
        $this->assertContains('bombocado-2026-10-09-003000', $this->copias());
    }

    public function test_o_diario_nao_repete_a_copia_do_dia(): void
    {
        $this->dump();
        $this->travelTo('2026-12-27 01:30:00'); // ainda dia 26 em Brasília
        $this->copiaAntiga('bombocado-2026-12-26-003000');
        $this->artisan('bombocado:backup --diario')->assertSuccessful();
        $this->assertCount(1, $this->copias());

        $this->travelTo('2026-12-27 03:30:00');
        $this->artisan('bombocado:backup --diario')->assertSuccessful();
        $this->assertCount(2, $this->copias());
    }

    public function test_sem_pasta_configurada_ou_existente_falha_com_o_motivo(): void
    {
        $this->dump();
        config(['backup.pasta' => null]);
        $this->artisan('bombocado:backup')->expectsOutputToContain('BACKUP_PASTA')->assertFailed();
        config(['backup.pasta' => "{$this->pasta}/nao-existe"]);
        $this->artisan('bombocado:backup')->assertFailed();
    }

    public function test_a_senha_do_banco_nao_vai_na_linha_de_comando(): void
    {
        config(['database.connections.sqlite.password' => 'segredo-do-banco']);
        $this->dump();
        $this->artisan('bombocado:backup')->assertSuccessful();

        Process::assertRan(fn ($processo) => str_contains(implode(' ', (array) $processo->command), 'mariadb-dump')
            && ! str_contains(implode(' ', (array) $processo->command), 'segredo-do-banco')
            && $processo->environment['MYSQL_PWD'] === 'segredo-do-banco');
    }
}
