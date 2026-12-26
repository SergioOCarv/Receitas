<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

    /** A receita ou o rascunho que saiu deste pedido, mesmo na lixeira. As fotos podem dar até 3: esta é a primeira. */
    public function receita(): HasOne
    {
        return $this->hasOne(Receita::class, 'pedido_id')->withTrashed()->orderBy('id');
    }

    /** Onde o rascunho já está; sem ele, o livro pedido; se este acabou ou a pessoa saiu dele, o pessoal. */
    public function destino(): Livro
    {
        if ($rascunho = $this->receita()->first()) {
            return $rascunho->livro;
        }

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

    /**
     * As fotos das páginas ficam enquanto alguma receita do envio, mesmo na lixeira, for rascunho ou
     * estiver por conferir (P58). Quem muda isso chama aqui.
     */
    public function apagarPaginasSemUso(): void
    {
        $emUso = in_array($this->situacao, self::EM_ANDAMENTO, true) || Receita::withTrashed()
            ->where('pedido_id', $this->id)
            ->where(fn ($receitas) => $receitas->where('a_conferir', true)->orWhere('situacao', Receita::RASCUNHO))
            ->exists();
        if ($emUso) {
            return;
        }

        $arquivos = $this->paginas()->pluck('arquivo')->all();
        $this->paginas()->delete();
        // Só depois de o banco confirmar: arquivo apagado não volta.
        DB::afterCommit(fn () => Storage::disk('local')->delete($arquivos));
    }
}
