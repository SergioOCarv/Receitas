<?php

namespace App\Models;

use App\Support\TextoDeBusca;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Receita de um livro. Apagar (delete) só manda para a lixeira, preenchendo `apagada_em`
 * (P47); o forceDelete tira de vez, e o banco leva junto ingredientes, passos, tipos e favoritos.
 * Depois de 30 dias na lixeira, o `model:prune` diário a tira de vez, com as fotos.
 */
class Receita extends Model
{
    /** @use HasFactory<\Database\Factories\ReceitaFactory> */
    use HasFactory, Prunable, SoftDeletes;

    public const DIAS_NA_LIXEIRA = 30;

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

    protected function casts(): array
    {
        return ['a_conferir' => 'boolean', 'duvidas' => 'array', 'preparo_incompleto' => 'boolean', 'letra_cursiva' => 'boolean'];
    }

    /** @var list<string> fotos originais a tirar do disco depois do forceDelete, que as leva do banco */
    private array $originaisApagadas = [];

    /** O `titulo_busca` acompanha o título, por qualquer caminho que a receita seja gravada. */
    protected static function booted(): void
    {
        static::saving(function (Receita $receita) {
            if ($receita->isDirty('titulo')) {
                // O texto simples pode ser mais comprido que o título ("ß" vira "ss").
                $receita->titulo_busca = mb_substr(TextoDeBusca::normalizar($receita->titulo), 0, 120);
            }
        });

        static::forceDeleting(function (Receita $receita) {
            $receita->originaisApagadas = $receita->fotosOriginais()->pluck('arquivo')->all();
        });
        static::forceDeleted(function (Receita $receita) {
            $receita->pedido?->apagarPaginasSemUso();
            DB::afterCommit(fn () => Storage::disk('local')->delete($receita->originaisApagadas));
        });
    }

    public function livro(): BelongsTo
    {
        return $this->belongsTo(Livro::class);
    }

    /** Nulo quando o autor excluiu a conta ("autor removido"). */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    /** O envio do Compartilhar de que ela veio; nulo nas escritas à mão e nas cópias. */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(PedidoDeImportacao::class);
    }

    /** Rascunho sem ingredientes nem preparo: a leitura pode preencher sem apagar o que a pessoa escreveu. */
    public function esperaLeitura(): bool
    {
        return $this->situacao === self::RASCUNHO && ! $this->trashed()
            && $this->ingredientes()->doesntExist() && $this->passos()->doesntExist();
    }

    /** "Ler de novo" (P60). Quem trocou o link no rascunho não quer mais a leitura do antigo. */
    public function podeSerLidaDeNovo(): bool
    {
        return $this->pedido?->situacao === PedidoDeImportacao::RASCUNHO
            && $this->link_origem === $this->pedido->link
            && ($this->pedido->origem !== 'foto' || $this->pedido->paginas()->exists()) // a foto já pode ter sido apagada
            && $this->esperaLeitura();
    }

    /** Só na receita em letra cursiva (C-125). */
    public function fotosOriginais(): HasMany
    {
        return $this->hasMany(FotoOriginal::class)->orderBy('ordem');
    }

    /** Tem de onde guardar a foto original: as páginas do envio ou as que já são dela. */
    public function temFotoOriginal(): bool
    {
        return $this->fotosOriginais()->exists() || ($this->pedido?->paginas->contains->pronta() ?? false);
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

    /** Quantos dias faltam para sumir da lixeira (o último dia conta como 1). */
    public function diasNaLixeira(): int
    {
        $fim = $this->apagada_em->addDays(self::DIAS_NA_LIXEIRA);

        return max(1, (int) ceil(now()->diffInDays($fim)));
    }

    /** O que o `model:prune` apaga. O Laravel inclui as da lixeira e usa forceDelete. */
    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('apagada_em', '<=', now()->subDays(self::DIAS_NA_LIXEIRA));
    }

    /** Antes de sair do banco (limpeza diária e "Apagar de vez"): as fotos saem do disco. */
    protected function pruning(): void
    {
        Storage::disk('public')->delete(array_filter([$this->foto, $this->foto_miniatura]));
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
