<?php

namespace App\Models;

use App\Notifications\RedefinirSenhaNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const MENSAGEM_BLOQUEADA = 'Sua conta está bloqueada. Fale com o administrador.';

    /**
     * Campos que podem vir de formulário. Administrador, bloqueio, foto e livro padrão
     * ficam de fora: só o próprio app os grava.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'e_admin' => 'boolean',
            'bloqueado_em' => 'datetime',
        ];
    }

    /** Livros dos quais a pessoa é dona. */
    public function livros(): HasMany
    {
        return $this->hasMany(Livro::class, 'dono_id');
    }

    public function livroPessoal(): HasOne
    {
        return $this->hasOne(Livro::class, 'dono_id')->where('e_pessoal', true);
    }

    /** Destino das receitas que chegam pelo Compartilhar. */
    public function livroPadrao(): BelongsTo
    {
        return $this->belongsTo(Livro::class, 'livro_padrao_id');
    }

    /** Livros de que a pessoa participa: os dela e aqueles em que é membro. */
    public function livrosQueParticipa(): Builder
    {
        // Agrupado, para um filtro encadeado depois (whereKey, where...) valer para as duas condições.
        return Livro::query()->where(fn (Builder $livros) => $livros
            ->where('dono_id', $this->id)
            ->orWhereHas('membros', fn (Builder $membros) => $membros->whereKey($this->id)));
    }

    /** Para onde vai a receita nova: o livro padrão, se a pessoa ainda participa dele; senão, o pessoal. */
    public function livroDeDestino(): ?Livro
    {
        $padrao = $this->livroPadrao;

        return $padrao && $padrao->temMembro($this) ? $padrao : $this->livroPessoal;
    }

    /** Receitas que a pessoa marcou com a estrela. */
    public function favoritos(): BelongsToMany
    {
        return $this->belongsToMany(Receita::class, 'favoritos');
    }

    /** E-mail do "esqueci a senha", em português. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RedefinirSenhaNotification($token));
    }

    /** Administradores que conseguem entrar. */
    public function scopeAdministradoresAtivos(Builder $consulta): void
    {
        $consulta->where('e_admin', true)->whereNull('bloqueado_em');
    }

    /** Quem é o único administrador não pode excluir a própria conta. */
    public function eUnicoAdmin(): bool
    {
        return $this->e_admin && ! self::administradoresAtivos()->whereKeyNot($this->id)->exists();
    }

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_em !== null;
    }
}
