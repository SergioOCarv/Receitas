<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Receita manuscrita (C-125): o app não a lê, e a foto original fica com ela. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->boolean('letra_cursiva')->default(false)->after('preparo_incompleto');
        });

        Schema::create('fotos_originais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receita_id')->constrained('receitas')->cascadeOnDelete();
            $table->string('arquivo');
            $table->unsignedTinyInteger('ordem');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos_originais');
        Schema::table('receitas', function (Blueprint $table) {
            $table->dropColumn('letra_cursiva');
        });
    }
};
