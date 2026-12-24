<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Foto de uma página impressa. O arquivo fica no disco privado, nunca na pasta pública. */
class PaginaDoPedido extends Model
{
    public $timestamps = false;

    protected $table = 'paginas_do_pedido';

    protected $fillable = ['arquivo', 'ordem'];
}
