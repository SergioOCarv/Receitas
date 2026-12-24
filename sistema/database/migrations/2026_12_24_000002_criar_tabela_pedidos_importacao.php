<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedidos de importação (passo 50): cada link ou foto recebido pelo Compartilhar. Um pedido de
 * foto pode gerar mais de uma receita (P59), por isso a ligação fica na receita.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_importacao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Nulo = o livro foi apagado antes da leitura: a receita vai para o livro de destino da pessoa.
            $table->foreignId('livro_id')->nullable()->constrained('livros')->nullOnDelete();
            $table->string('origem', 10);
            $table->string('link', 2048)->nullable();
            // Resumo do link, para achar repetidos (o link inteiro não cabe num índice).
            $table->char('link_chave', 64)->nullable();
            // Identificação dada pelo celular: o toque duplo não cria dois pedidos.
            $table->uuid('envio');
            $table->string('situacao', 10)->default('recebido');
            $table->string('motivo')->nullable();
            $table->mediumText('texto_lido')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'envio']);
            $table->index(['livro_id', 'link_chave']);
            $table->index('situacao');
        });

        Schema::create('paginas_do_pedido', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos_importacao')->cascadeOnDelete();
            $table->string('arquivo');
            $table->unsignedTinyInteger('ordem');
        });

        Schema::table('receitas', function (Blueprint $table) {
            $table->foreignId('pedido_id')->nullable()->after('autor_id')->constrained('pedidos_importacao')->nullOnDelete();
            // Lida de uma foto e ainda não conferida (P58).
            $table->boolean('a_conferir')->default(false)->after('motivo_rascunho');
        });
    }

    public function down(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pedido_id');
            $table->dropColumn('a_conferir');
        });
        Schema::dropIfExists('paginas_do_pedido');
        Schema::dropIfExists('pedidos_importacao');
    }
};
