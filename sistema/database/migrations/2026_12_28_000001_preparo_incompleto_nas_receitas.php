<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** O link só trazia parte do modo de preparo (C-123): a tela avisa até alguém salvar a receita. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->boolean('preparo_incompleto')->default(false)->after('duvidas');
        });
    }

    public function down(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->dropColumn('preparo_incompleto');
        });
    }
};
