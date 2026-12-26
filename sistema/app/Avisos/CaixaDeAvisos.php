<?php

namespace App\Avisos;

use App\Listeners\MarcarEmailDeTeste;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Avisos ao administrador (passo 63). O app só grava o arquivo (assunto, linha vazia, texto); quem envia pela
 * agentes@, e sabe o destinatário, é a tarefa do notebook (producao/enviar-avisos.sh).
 */
class CaixaDeAvisos
{
    public const PASTA = 'avisos';

    /**
     * Cada chave sai uma vez só. Nunca lança erro: um aviso não pode custar a leitura de uma receita.
     *
     * @param  string  $chave  só letras minúsculas, números e hífens: vira nome de arquivo
     */
    public function gravar(string $chave, string $assunto, string $texto): void
    {
        try {
            if (! $this->reservar($chave)) {
                return;
            }

            try {
                $this->escrever($chave, $assunto, $texto);
            } catch (Throwable $erro) {
                DB::table('avisos_enviados')->where('chave', $chave)->delete(); // tenta de novo na próxima
                throw $erro;
            }
        } catch (Throwable $erro) {
            report($erro);
        }
    }

    /** Dá a chave por avisada, sem mandar nada. Falso se já estava. */
    public function reservar(string $chave): bool
    {
        return DB::table('avisos_enviados')->insertOrIgnore(['chave' => $chave, 'criado_em' => now()]) === 1;
    }

    private function escrever(string $chave, string $assunto, string $texto): void
    {
        $disco = Storage::disk('local');
        $assunto = Str::squish($assunto).(app()->isProduction() ? '' : MarcarEmailDeTeste::SUFIXO);
        $arquivo = self::PASTA."/{$chave}";

        // Com outro nome até ficar pronto: a tarefa só lê os .txt.
        if (! $disco->put("{$arquivo}.parte", "{$assunto}\n\n".trim($texto)."\n") || ! $disco->move("{$arquivo}.parte", "{$arquivo}.txt")) {
            throw new RuntimeException("O aviso {$chave} não pôde ser gravado.");
        }
    }
}
