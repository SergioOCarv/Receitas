<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('convites', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('email')->index();
            // Só o SHA-256 do token: o token existe apenas no link do e-mail.
            $table->char('token_hash', 64)->unique();
            $table->foreignId('convidado_por_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('expira_em')->nullable();
            $table->timestamp('usado_em')->nullable();
            $table->timestamp('cancelado_em')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('convites');
    }
};
