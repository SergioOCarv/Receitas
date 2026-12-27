<?php

namespace Tests\Feature\Admin;

use App\Operacao\Backup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Aviso ao administrador quando o backup para (passo 71). */
class AvisoDeBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->pasta = sys_get_temp_dir().'/aviso-backup-'.Str::random(8);
        File::makeDirectory("{$this->pasta}/bombocado-2026-12-26-003000", recursive: true);
        config(['backup.pasta' => $this->pasta]);
        $this->travelTo('2026-12-27 06:00:00'); // 3h do dia 27 em Brasília: 26 horas e meia depois
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pasta);
        parent::tearDown();
    }

    private function conferir(): array
    {
        $this->artisan('bombocado:conferir-avisos')->assertSuccessful();

        return Storage::disk('local')->files('avisos');
    }

    private function backupQueFalha(): void
    {
        Process::fake(['*mariadb-dump*' => Process::result(errorOutput: "sem acesso\nao banco", exitCode: 2)]);
        $this->artisan('bombocado:backup')->assertFailed();
    }

    public function test_copia_recente_nao_avisa_nem_depois_de_uma_falha(): void
    {
        $this->travelTo('2026-12-27 05:20:00'); // 25 h 50 min
        $this->backupQueFalha();
        $this->assertSame([], $this->conferir());
    }

    public function test_sem_copia_nova_avisa_com_o_motivo(): void
    {
        $this->backupQueFalha();
        $this->assertSame(['avisos/backup-2026-12-27.txt'], $this->conferir());

        $this->assertSame(implode("\n", [
            'Bom Bocado: o backup não está sendo feito - teste do docker',
            '',
            'O Bom Bocado está há mais de um dia sem uma cópia de segurança nova. O app continua funcionando, e as cópias anteriores estão guardadas.',
            '',
            '- Última cópia: 26/12/2026, às 00:30',
            '- Motivo da última falha: A cópia do banco falhou: sem acesso ao banco',
            '',
            'O app tenta de novo a cada hora. Se este aviso chegar outra vez amanhã, abra o projeto Receitas no Claude e peça para verificar o backup.',
            '',
        ]), Storage::disk('local')->get('avisos/backup-2026-12-27.txt'));
    }

    public function test_avisa_uma_vez_por_dia_enquanto_durar(): void
    {
        $this->conferir();
        $this->assertCount(1, $this->conferir());
        $this->travelTo('2026-12-28 06:00:00');
        $this->assertCount(2, $this->conferir());
    }

    public function test_diz_quando_o_backup_nem_rodou(): void
    {
        $this->conferir();
        $this->assertStringContainsString('- Motivo da última falha: o backup não chegou a rodar', Storage::disk('local')->get('avisos/backup-2026-12-27.txt'));
    }

    public function test_uma_copia_boa_apaga_o_motivo_antigo(): void
    {
        $this->backupQueFalha();
        Process::fake(['*mariadb-dump*' => function ($processo) {
            file_put_contents(Str::after(collect($processo->command)->first(fn ($p) => str_starts_with($p, '--result-file=')), '='), "-- Dump completed\n");

            return Process::result();
        }]);
        $this->artisan('bombocado:backup')->assertSuccessful();
        $this->assertNull(Backup::ultimaFalha());
        $this->assertSame([], $this->conferir());
    }

    public function test_sem_nenhuma_copia_ou_sem_a_pasta_tambem_avisa(): void
    {
        File::deleteDirectory($this->pasta);
        $this->conferir();
        $texto = Storage::disk('local')->get('avisos/backup-2026-12-27.txt');
        $this->assertStringContainsString('- Última cópia: nenhuma', $texto);
        $this->assertStringNotContainsString('cópias anteriores', $texto);
    }

    public function test_sem_backup_configurado_nao_avisa(): void
    {
        config(['backup.pasta' => null]);
        $this->assertSame([], $this->conferir());
    }
}
