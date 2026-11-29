<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Livro extends Model
{
    protected $fillable = ['nome', 'e_pessoal'];

    protected function casts(): array
    {
        return ['e_pessoal' => 'boolean'];
    }

    public function dono(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dono_id');
    }
}
