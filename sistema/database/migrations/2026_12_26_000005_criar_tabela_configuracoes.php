<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ajustes do administrador (passo 61): no máximo uma linha. Sem ela, valem os padrões de App\Models\Configuracao. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('cota_diaria');
            $table->unsignedBigInteger('teto_mensal_microdolares');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes');
    }
};
