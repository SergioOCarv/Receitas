<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pessoas que os usuários indicam para usar o app (passo 63a, design 5.15). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indicacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicado_por_id')->constrained('users')->cascadeOnDelete();
            $table->string('nome');
            $table->string('email')->index();
            $table->string('situacao', 20)->default('pendente')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indicacoes');
    }
};
