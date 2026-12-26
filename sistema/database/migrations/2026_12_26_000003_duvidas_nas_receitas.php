<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** O que a IA não teve certeza ao ler a foto (passo 55a): o aviso de conferência mostra no passo 56b. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->json('duvidas')->nullable()->after('a_conferir');
        });
    }

    public function down(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->dropColumn('duvidas');
        });
    }
};
