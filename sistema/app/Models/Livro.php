<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Livro extends Model
{
    /** @use HasFactory<\Database\Factories\LivroFactory> */
    use HasFactory;

    protected $fillable = ['nome', 'e_pessoal'];

    protected function casts(): array
    {
        return ['e_pessoal' => 'boolean'];
    }

    public function dono(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dono_id');
    }

    /** Membros além do dono, do mais antigo para o mais novo. */
    public function membros(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'livro_membros')
            ->withTimestamps()
            ->orderByPivot('created_at')
            ->orderByPivot('id');
    }

    public function receitas(): HasMany
    {
        return $this->hasMany(Receita::class);
    }

    /** A única porta para saber se alguém participa do livro: o dono ou um membro. */
    public function temMembro(User $usuario): bool
    {
        return (int) $this->dono_id === (int) $usuario->id
            || $this->membros()->whereKey($usuario->id)->exists();
    }
}
