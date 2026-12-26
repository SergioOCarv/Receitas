<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cada chamada à IA, com o custo estimado (passo 60). Não diz qual receita foi lida. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uso_ia', function (Blueprint $table) {
            $table->id();
            // Nulo = a conta foi excluída: o custo continua no total do mês.
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('modelo', 60);
            $table->unsignedInteger('tokens_entrada');
            $table->unsignedInteger('tokens_saida');
            // Milionésimos de dólar, em número inteiro: a soma não acumula erro de arredondamento.
            $table->unsignedBigInteger('custo_microdolares');
            $table->timestamp('criado_em')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uso_ia');
    }
};
