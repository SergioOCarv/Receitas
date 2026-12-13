<?php

use App\Support\TextoDeBusca;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Título no formato da busca (passo 39), preenchido também nas receitas que já existem. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receitas', function (Blueprint $table) {
            $table->string('titulo_busca', 120)->default('')->after('titulo');
        });

        // Pelo DB, e não pelo modelo: pega também as da lixeira e não mexe no updated_at.
        DB::table('receitas')->select('id', 'titulo')->orderBy('id')->each(function (object $receita) {
            DB::table('receitas')->where('id', $receita->id)->update([
                'titulo_busca' => mb_substr(TextoDeBusca::normalizar($receita->titulo), 0, 120),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('receitas', fn (Blueprint $table) => $table->dropColumn('titulo_busca'));
    }
};
