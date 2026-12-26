<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Uma leitura pode fazer duas chamadas (vídeo com fala). O código é sorteado: junta as duas sem dizer qual receita foi lida. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('uso_ia', function (Blueprint $table) {
            // Nulo = registro de antes desta coluna: cada um conta como uma leitura.
            $table->uuid('leitura')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('uso_ia', fn (Blueprint $table) => $table->dropColumn('leitura'));
    }
};
