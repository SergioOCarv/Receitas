<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Um passo do modo de preparo. */
class Passo extends Model
{
    public $timestamps = false;

    protected $fillable = ['ordem', 'texto'];

    public function receita(): BelongsTo
    {
        return $this->belongsTo(Receita::class);
    }
}
