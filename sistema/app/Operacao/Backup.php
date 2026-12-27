<?php

namespace App\Operacao;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Backup do app (passo 70): uma pasta por cópia, com o banco, as fotos e as páginas à espera de leitura.
 * A cópia só ganha o nome final depois de pronta, e as antigas só saem depois de uma nova dar certo.
 */
class Backup
{
    public const DIAS = 30;

    /** Mesmo vencidas, as últimas ficam: o backup pode ter passado semanas parado. */
    public const SEMPRE_FICAM = 7;

    public const FUSO = 'America/Sao_Paulo';

    private const NOME = '/^bombocado-(\d{4}-\d{2}-\d{2})-\d{6}$/';

    private const FALHA = 'backup.ultima-falha';

    /**
     * @return string a pasta da cópia
     *
     * @throws RuntimeException com o motivo, sem senha
     */
    public function fazer(): string
    {
        try {
            $copia = $this->copiar();
        } catch (RuntimeException $erro) {
            // Com o banco fora do ar, nem o motivo dá para guardar.
            rescue(fn () => Cache::forever(self::FALHA, $erro->getMessage()));
            throw $erro;
        }
        rescue(fn () => Cache::forget(self::FALHA));

        return $copia;
    }

    /** O motivo, se a última tentativa falhou. */
    public static function ultimaFalha(): ?string
    {
        return Cache::get(self::FALHA);
    }

    public function ultimaCopia(): ?Carbon
    {
        $pasta = rtrim((string) config('backup.pasta'), '/');
        $nome = basename((string) array_key_last(is_dir($pasta) ? $this->copias($pasta) : []));

        return $nome === '' ? null : Carbon::createFromFormat('Y-m-d-His', substr($nome, strlen('bombocado-')), self::FUSO);
    }

    private function copiar(): string
    {
        $pasta = $this->pasta();
        $this->apagarRestos($pasta);

        $nome = 'bombocado-'.now(self::FUSO)->format('Y-m-d-His');
        $parcial = "{$pasta}/.parcial-{$nome}";
        try {
            if (! @mkdir($parcial)) {
                throw new RuntimeException('Não consegui criar a pasta da cópia.');
            }
            // O banco primeiro: uma foto que chegue no meio sobra na cópia, em vez de faltar.
            $this->copiarBanco("{$parcial}/banco.sql");
            $this->compactar(Storage::disk('public')->path(''), "{$parcial}/fotos.tar.gz");
            $this->compactar(Storage::disk('local')->path('paginas'), "{$parcial}/paginas.tar.gz");
            if (! @rename($parcial, "{$pasta}/{$nome}")) {
                throw new RuntimeException('Não consegui dar o nome final à cópia.');
            }
        } catch (RuntimeException $erro) {
            File::deleteDirectory($parcial);
            throw $erro;
        }

        $this->apagarAntigas($pasta);

        return "{$pasta}/{$nome}";
    }

    public function jaFezHoje(): bool
    {
        return in_array(now(self::FUSO)->toDateString(), $this->copias($this->pasta()), true);
    }

    private function pasta(): string
    {
        $pasta = rtrim((string) config('backup.pasta'), '/');
        if ($pasta === '') {
            throw new RuntimeException('A pasta do backup não está configurada (BACKUP_PASTA).');
        }
        if (! is_dir($pasta)) {
            throw new RuntimeException("A pasta do backup não existe: {$pasta}");
        }

        return $pasta;
    }

    private function copiarBanco(string $sql): void
    {
        $banco = config('database.connections.'.config('database.default'));

        $dump = Process::timeout(1800)->env(['MYSQL_PWD' => (string) ($banco['password'] ?? '')])->run([
            'mariadb-dump',
            '--host='.($banco['host'] ?? ''),
            '--port='.($banco['port'] ?? ''),
            '--user='.($banco['username'] ?? ''),
            '--single-transaction',
            '--routines',
            "--result-file={$sql}",
            $banco['database'],
        ]);
        if ($dump->failed()) {
            throw new RuntimeException('A cópia do banco falhou: '.mb_substr(trim($dump->errorOutput()), 0, 300));
        }
        // A última linha só existe quando o banco foi copiado até o fim.
        if (! is_file($sql) || ! str_contains((string) file_get_contents($sql, offset: max(0, filesize($sql) - 200)), '-- Dump completed')) {
            throw new RuntimeException('A cópia do banco saiu incompleta.');
        }
        if (Process::timeout(1800)->run(['gzip', $sql])->failed()) {
            throw new RuntimeException('Não consegui compactar a cópia do banco.');
        }
    }

    private function compactar(string $origem, string $destino): void
    {
        File::ensureDirectoryExists($origem);
        $tar = Process::timeout(1800)->run(['tar', '-czf', $destino, '-C', $origem, '.']);
        // 1: um arquivo mudou ou saiu durante a cópia. O resto está inteiro.
        if (! in_array($tar->exitCode(), [0, 1], true)) {
            throw new RuntimeException('Não consegui compactar as fotos: '.mb_substr(trim($tar->errorOutput()), 0, 300));
        }
    }

    /** @return array<string, string> caminho => dia, da mais antiga para a mais nova */
    private function copias(string $pasta): array
    {
        $copias = [];
        foreach (File::directories($pasta) as $caminho) {
            if (preg_match(self::NOME, basename($caminho), $partes)) {
                $copias[$caminho] = $partes[1];
            }
        }
        ksort($copias);

        return $copias;
    }

    private function apagarAntigas(string $pasta): void
    {
        $limite = now(self::FUSO)->subDays(self::DIAS)->toDateString();
        foreach (array_slice($this->copias($pasta), 0, -self::SEMPRE_FICAM, true) as $caminho => $dia) {
            if ($dia < $limite) {
                File::deleteDirectory($caminho);
            }
        }
    }

    /** Cópias interrompidas (o notebook desligou no meio). As recentes podem ser de outra em andamento. */
    private function apagarRestos(string $pasta): void
    {
        foreach (glob("{$pasta}/.parcial-*", GLOB_ONLYDIR) ?: [] as $resto) {
            if (filemtime($resto) < time() - 7200) {
                File::deleteDirectory($resto);
            }
        }
    }
}
