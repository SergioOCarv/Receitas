<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Convite para criar conta: vale 7 dias e uma vez só (design 5.1). */
class Convite extends Model
{
    /** @use HasFactory<\Database\Factories\ConviteFactory> */
    use HasFactory;

    public const DIAS_DE_VALIDADE = 7;

    protected $table = 'convites';

    /** Só o próprio app grava convites (nunca um formulário direto). */
    protected $guarded = [];

    protected $hidden = ['token_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expira_em' => 'datetime',
            'usado_em' => 'datetime',
            'cancelado_em' => 'datetime',
        ];
    }

    public static function hashDo(string $token): string
    {
        return hash('sha256', $token);
    }

    /** O convite do link, em qualquer situação; quem usa confere se está pendente. */
    public static function porToken(string $token): ?self
    {
        return self::where('token_hash', self::hashDo($token))->first();
    }

    public function convidadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'convidado_por_id');
    }

    /** "pendente", "vencido", "aceito" ou "cancelado". */
    public function situacao(): string
    {
        return match (true) {
            $this->usado_em !== null => 'aceito',
            $this->cancelado_em !== null => 'cancelado',
            $this->expira_em === null || $this->expira_em->isPast() => 'vencido',
            default => 'pendente',
        };
    }

    /** Os que ainda valem. */
    public function scopePendentes(Builder $consulta): void
    {
        $consulta->abertos()->where('expira_em', '>', now());
    }

    /** Pendentes e vencidos: os que ainda podem ser reenviados ou cancelados. */
    public function scopeAbertos(Builder $consulta): void
    {
        $consulta->whereNull('usado_em')->whereNull('cancelado_em');
    }
}
