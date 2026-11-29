<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livros', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            // Restringe: apagar um usuário não pode apagar livros em silêncio (a exclusão de conta trata disso).
            $table->foreignId('dono_id')->constrained('users')->restrictOnDelete();
            $table->boolean('e_pessoal')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livros');
    }
};
