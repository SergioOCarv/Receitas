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

    public const PRONTO = 'pronto';

    public const RASCUNHO = 'rascunho';

    /** O link levou a um post que já estava no livro. */
    public const REPETIDO = 'repetido';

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

    /** O livro pedido; se ele acabou ou a pessoa saiu dele, o pessoal. */
    public function destino(): Livro
    {
        $livro = $this->livro()->first();

        return $livro?->temMembro($this->usuario) ? $livro : $this->usuario->livroPessoal;
    }

    /** Título do rascunho que não chegou a ser lido. */
    public function nomeProvisorio(): string
    {
        return match (true) {
            $this->origem === self::FOTO => 'Receita da foto',
            str_contains((string) parse_url((string) $this->link, PHP_URL_HOST), 'instagram.com') => 'Receita do Instagram',
            str_contains((string) parse_url((string) $this->link, PHP_URL_HOST), 'youtube.com') => 'Receita do YouTube',
            default => 'Receita de um site',
        };
    }

    public function paginas(): HasMany
    {
        return $this->hasMany(PaginaDoPedido::class, 'pedido_id')->orderBy('ordem');
    }
}
