<?php

use App\Support\Tipos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabelas das receitas (passo 29): membros dos livros, tipos, receitas, ingredientes,
 * passos e favoritos. Os 18 tipos são gravados aqui, para a produção já nascer com eles.
 */
return new class extends Migration
{
    public function up(): void
    {
        // O dono do livro não entra aqui. O created_at mostra o membro mais antigo (passo 48a).
        Schema::create('livro_membros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('livro_id')->constrained('livros')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['livro_id', 'user_id']);
        });

        Schema::create('tipos', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('nome', 40);
            $table->unsignedTinyInteger('ordem');
        });

        $ordem = 0;
        foreach (Tipos::TODOS as $slug => $nome) {
            DB::table('tipos')->insert(['slug' => $slug, 'nome' => $nome, 'ordem' => $ordem++]);
        }

        Schema::create('receitas', function (Blueprint $table) {
            $table->id();
            // Restringe: apagar um livro exige tirar as receitas antes (Fase 6), para nada sumir em silêncio.
            $table->foreignId('livro_id')->constrained('livros')->restrictOnDelete();
            // Nulo = "autor removido" (a pessoa excluiu a conta, passo 48a).
            $table->foreignId('autor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('situacao', 10)->default('pronta');
            $table->string('titulo', 120);
            $table->text('descricao')->nullable();
            $table->string('porcoes', 40)->nullable();
            $table->string('tempo', 40)->nullable();
            $table->string('foto')->nullable();
            $table->string('foto_miniatura')->nullable();
            $table->string('link_origem', 2048)->nullable();
            $table->string('idioma_original', 10)->nullable();
            $table->string('motivo_rascunho')->nullable();
            $table->timestamp('apagada_em')->nullable();
            $table->timestamps();
            $table->index(['livro_id', 'apagada_em', 'created_at']);
        });

        Schema::create('ingredientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receita_id')->constrained('receitas')->cascadeOnDelete();
            $table->unsignedSmallInteger('ordem');
            $table->string('texto', 300);
            $table->string('nome_busca', 300);
        });

        Schema::create('passos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receita_id')->constrained('receitas')->cascadeOnDelete();
            $table->unsignedSmallInteger('ordem');
            $table->text('texto');
        });

        // O tipo de ordem 0 é o principal, que dá a cor da receita.
        Schema::create('receita_tipo', function (Blueprint $table) {
            $table->foreignId('receita_id')->constrained('receitas')->cascadeOnDelete();
            $table->foreignId('tipo_id')->constrained('tipos')->restrictOnDelete();
            $table->unsignedTinyInteger('ordem');
            $table->primary(['receita_id', 'tipo_id']);
        });

        Schema::create('favoritos', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receita_id')->constrained('receitas')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'receita_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favoritos');
        Schema::dropIfExists('receita_tipo');
        Schema::dropIfExists('passos');
        Schema::dropIfExists('ingredientes');
        Schema::dropIfExists('receitas');
        Schema::dropIfExists('tipos');
        Schema::dropIfExists('livro_membros');
    }
};
