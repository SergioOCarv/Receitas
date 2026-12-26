<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Quantas vezes a fila começou a ler o pedido (passo 56): depois de 3 sem terminar, vira rascunho. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_importacao', function (Blueprint $table) {
            $table->unsignedTinyInteger('tentativas')->default(0)->after('situacao');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_importacao', function (Blueprint $table) {
            $table->dropColumn('tentativas');
        });
    }
};
