<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quando a pessoa viu o aviso de que o link já estava no livro (passo 57). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_importacao', function (Blueprint $table) {
            $table->timestamp('avisado_em')->nullable()->after('motivo');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_importacao', function (Blueprint $table) {
            $table->dropColumn('avisado_em');
        });
    }
};
