<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tipo de receita da lista fixa (App\Support\Tipos). Só a migração grava esta tabela. */
class Tipo extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];
}
