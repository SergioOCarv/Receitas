<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Alguém que um usuário indicou; só o administrador convida (design 5.15). */
class Indicacao extends Model
{
    /** @use HasFactory<\Database\Factories\IndicacaoFactory> */
    use HasFactory;

    public const PENDENTE = 'pendente';

    public const CONVIDADA = 'convidada';

    public const RECUSADA = 'recusada';

    protected $table = 'indicacoes';

    /** Só o próprio app grava indicações (nunca um formulário direto). */
    protected $guarded = [];

    protected $attributes = ['situacao' => self::PENDENTE];

    public function indicadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'indicado_por_id');
    }

    public function scopePendentes(Builder $consulta): void
    {
        $consulta->where('situacao', self::PENDENTE);
    }
}
