<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Saldo real da API, digitado pelo administrador (passo 62a). Vale o último. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saldos_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('valor_microdolares');
            $table->timestamp('informado_em')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saldos_ia');
    }
};
