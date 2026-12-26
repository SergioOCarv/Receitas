<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Foto de uma página impressa. O arquivo fica no disco privado, nunca na pasta pública. */
class PaginaDoPedido extends Model
{
    /** Final do nome depois do PrepararPagina: JPEG em pé e sem os dados escondidos. */
    public const PRONTA = '-pronta.jpg';

    public $timestamps = false;

    protected $table = 'paginas_do_pedido';

    protected $fillable = ['arquivo', 'ordem'];

    /** Só a preparada aparece na tela: a original pode ser HEIC e diz onde foi tirada. */
    public function pronta(): bool
    {
        return str_ends_with($this->arquivo, self::PRONTA);
    }
}
