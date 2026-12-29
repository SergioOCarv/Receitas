<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Ajustes do administrador, numa linha só. Ler e gravar sempre por `Configuracao::atual()`. */
class Configuracao extends Model
{
    protected $table = 'configuracoes';

    protected $fillable = ['cota_diaria', 'cota_manuscritas', 'teto_mensal_microdolares'];

    /** Os valores de quem nunca ajustou nada (P62). */
    protected $attributes = [
        'cota_diaria' => 30,
        'cota_manuscritas' => 10, // por mês (C-128)
        'teto_mensal_microdolares' => 2_000_000, // US$ 2
    ];

    protected function casts(): array
    {
        return ['cota_diaria' => 'integer', 'cota_manuscritas' => 'integer', 'teto_mensal_microdolares' => 'integer'];
    }

    public static function atual(): self
    {
        return self::query()->oldest('id')->firstOrNew();
    }
}
