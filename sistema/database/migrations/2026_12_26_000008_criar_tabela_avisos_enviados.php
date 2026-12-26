<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Os avisos que já saíram pela caixa de avisos: cada chave sai uma vez só (passo 63). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos_enviados', function (Blueprint $table) {
            $table->string('chave', 100)->primary();
            $table->timestamp('criado_em')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_enviados');
    }
};
