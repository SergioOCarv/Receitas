<?php

namespace App\Avisos;

use App\Operacao\Backup;
use App\Support\UmaLinha;

/** Avisa o administrador quando o backup para (passo 71). Texto aprovado pelo Sergio em 2026-12-26. */
class AvisoDeBackup
{
    /** Um dia e uma folga: a cópia sai de madrugada e tenta de novo a cada hora. */
    private const HORAS = 26;

    public function __construct(private readonly CaixaDeAvisos $caixa, private readonly Backup $backup) {}

    /** Olha a data da cópia, e não a última falha: pega também o backup que nem chegou a rodar. */
    public function conferir(): void
    {
        if (! config('backup.pasta')) {
            return;
        }
        $ultima = $this->backup->ultimaCopia();
        if ($ultima?->gt(now()->subHours(self::HORAS))) {
            return;
        }

        // Um por dia, enquanto o problema durar.
        $this->caixa->gravar('backup-'.now(Backup::FUSO)->toDateString(), 'Bom Bocado: o backup não está sendo feito', implode("\n", [
            'O Bom Bocado está há mais de um dia sem uma cópia de segurança nova. O app continua funcionando'.($ultima ? ', e as cópias anteriores estão guardadas.' : '.'),
            '',
            '- Última cópia: '.($ultima?->format('d/m/Y, \à\s H:i') ?? 'nenhuma'),
            '- Motivo da última falha: '.UmaLinha::de(Backup::ultimaFalha() ?? 'o backup não chegou a rodar'),
            '',
            'O app tenta de novo a cada hora. Se este aviso chegar outra vez amanhã, abra o projeto Receitas no Claude e peça para verificar o backup.',
        ]));
    }
}
