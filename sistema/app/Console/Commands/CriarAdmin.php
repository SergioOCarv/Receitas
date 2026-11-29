<?php

namespace App\Console\Commands;

use App\Acoes\CriarConta;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CriarAdmin extends Command
{
    protected $signature = 'bombocado:criar-admin {email : E-mail do administrador} {nome : Nome que aparece no app}';

    protected $description = 'Cria uma conta de administrador, sem senha conhecida';

    public function handle(CriarConta $criarConta): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $nome = trim($this->argument('nome'));

        $validacao = Validator::make(compact('email', 'nome'), [
            'email' => ['required', 'email', 'max:255'],
            'nome' => ['required', 'string', 'max:80'],
        ]);

        if ($validacao->fails()) {
            $this->error('E-mail ou nome inválido.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('Já existe uma conta com esse e-mail. Nada foi alterado.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($criarConta, $nome, $email) {
            $criarConta->executar($nome, $email, null)->forceFill(['e_admin' => true])->save();
        });

        $this->info("Conta criada. Defina a senha pelo 'Esqueci a senha' na tela de login.");

        return self::SUCCESS;
    }
}
