<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uma linha de ingrediente. `nome_busca` é o texto sem acento e em minúsculas (TextoDeBusca). */
class Ingrediente extends Model
{
    public $timestamps = false;

    protected $fillable = ['ordem', 'texto', 'nome_busca'];

    public function receita(): BelongsTo
    {
        return $this->belongsTo(Receita::class);
    }
}
