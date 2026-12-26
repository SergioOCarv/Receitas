<?php

namespace App\Models;

use App\Consultas\ConsumoDeIa;
use Illuminate\Database\Eloquent\Model;

/** O saldo real da API que o administrador informou (passo 62a): a Anthropic não tem consulta de saldo. */
class SaldoDeIa extends Model
{
    public const CREATED_AT = 'informado_em';

    public const UPDATED_AT = null;

    protected $table = 'saldos_ia';

    protected $fillable = ['user_id', 'valor_microdolares'];

    protected function casts(): array
    {
        return ['valor_microdolares' => 'integer'];
    }

    /** O último informado; nulo se ninguém informou. */
    public static function atual(): ?self
    {
        return self::query()->latest('id')->first();
    }

    /** Menos o que o app gastou depois. Gasto fora do app com a mesma conta não entra. Nunca fica negativo. */
    public function estimado(): int
    {
        return max(0, $this->valor_microdolares - ConsumoDeIa::desde($this->informado_em));
    }
}
