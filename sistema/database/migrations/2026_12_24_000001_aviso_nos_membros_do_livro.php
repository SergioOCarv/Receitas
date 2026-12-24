<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quando a pessoa viu o aviso "Ana pôs você no livro Família" (P52). Nulo: ainda não viu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('livro_membros', function (Blueprint $table) {
            $table->timestamp('avisado_em')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('livro_membros', function (Blueprint $table) {
            $table->dropColumn('avisado_em');
        });
    }
};
