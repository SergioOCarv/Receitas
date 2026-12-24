<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Um link ou um conjunto de fotos que a pessoa mandou para virar receita (passo 50). */
class PedidoDeImportacao extends Model
{
    public const LINK = 'link';

    public const FOTO = 'foto';

    public const RECEBIDO = 'recebido';

    public const LENDO = 'lendo';

    /** Ainda vai virar receita. */
    public const EM_ANDAMENTO = [self::RECEBIDO, self::LENDO];

    /** Pasta das fotos das páginas no disco privado. */
    public const PASTA = 'paginas';

    protected $table = 'pedidos_importacao';

    protected $fillable = ['livro_id', 'origem', 'link', 'link_chave', 'envio'];

    protected $attributes = ['situacao' => self::RECEBIDO];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Nulo quando o livro foi apagado antes da leitura. */
    public function livro(): BelongsTo
    {
        return $this->belongsTo(Livro::class);
    }

    public function paginas(): HasMany
    {
        return $this->hasMany(PaginaDoPedido::class, 'pedido_id')->orderBy('ordem');
    }
}
