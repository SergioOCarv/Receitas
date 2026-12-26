<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Uma chamada à IA e o que ela custou (passo 60). Gravada só pelo ExtratorClaude. */
class UsoDeIa extends Model
{
    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    protected $table = 'uso_ia';

    protected $fillable = ['user_id', 'leitura', 'modelo', 'tokens_entrada', 'tokens_saida', 'custo_microdolares'];

    protected function casts(): array
    {
        return ['tokens_entrada' => 'integer', 'tokens_saida' => 'integer', 'custo_microdolares' => 'integer'];
    }
}
