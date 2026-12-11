<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Receita de um livro. Apagar (delete) só manda para a lixeira, preenchendo `apagada_em`
 * (P47); o forceDelete tira de vez, e o banco leva junto ingredientes, passos, tipos e favoritos.
 */
class Receita extends Model
{
    /** @use HasFactory<\Database\Factories\ReceitaFactory> */
    use HasFactory, SoftDeletes;

    public const PRONTA = 'pronta';

    public const RASCUNHO = 'rascunho';

    public const DELETED_AT = 'apagada_em';

    /** Livro, autor, situação e fotos ficam de fora: só o próprio app os grava. */
    protected $fillable = [
        'titulo',
        'descricao',
        'porcoes',
        'tempo',
        'link_origem',
    ];

    public function livro(): BelongsTo
    {
        return $this->belongsTo(Livro::class);
    }

    /** Nulo quando o autor excluiu a conta ("autor removido"). */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    public function ingredientes(): HasMany
    {
        return $this->hasMany(Ingrediente::class)->orderBy('ordem');
    }

    public function passos(): HasMany
    {
        return $this->hasMany(Passo::class)->orderBy('ordem');
    }

    public function tipos(): BelongsToMany
    {
        return $this->belongsToMany(Tipo::class, 'receita_tipo')->withPivot('ordem')->orderByPivot('ordem');
    }

    public function favoritadaPor(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favoritos');
    }

    /** O primeiro tipo escolhido: dá a cor da receita. */
    public function tipoPrincipal(): ?Tipo
    {
        return $this->tipos->first();
    }

    /**
     * Troca os tipos pelos slugs informados, na ordem dada (o primeiro é o principal).
     *
     * @param  list<string>  $slugs
     */
    public function definirTipos(array $slugs): void
    {
        $ids = Tipo::whereIn('slug', $slugs)->pluck('id', 'slug');

        $ligacoes = [];
        foreach (array_values(array_unique($slugs)) as $ordem => $slug) {
            if (isset($ids[$slug])) {
                $ligacoes[$ids[$slug]] = ['ordem' => $ordem];
            }
        }

        $this->tipos()->sync($ligacoes);
        $this->unsetRelation('tipos');
    }
}
