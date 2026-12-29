<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Foto de uma receita manuscrita (C-125). O arquivo fica no disco privado; quem copia e apaga é o GuardarFotosOriginais. */
class FotoOriginal extends Model
{
    public $timestamps = false;

    protected $table = 'fotos_originais';

    protected $fillable = ['arquivo', 'ordem'];
}
