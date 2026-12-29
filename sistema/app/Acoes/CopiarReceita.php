<?php

namespace App\Acoes;

use App\Models\Livro;
use App\Models\Receita;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Cópia independente de uma receita, com quem copiou como autor (passo 47a). Leva tudo,
 * inclusive a foto (arquivos novos no disco), menos as estrelas.
 */
class CopiarReceita
{
    public function __construct(private GuardarFotosOriginais $originais) {}

    public function executar(Receita $original, Livro $destino, User $quem): Receita
    {
        $criados = [];

        try {
            return DB::transaction(function () use ($original, $destino, $quem, &$criados) {
                // Sem o pedido: "Ler de novo" preenche o rascunho original, não a cópia.
                $copia = $original->replicate(['foto', 'foto_miniatura', 'pedido_id']);
                $copia->setRelations([]);
                $copia->forceFill(['livro_id' => $destino->id, 'autor_id' => $quem->id])->save();

                foreach ($original->ingredientes()->get() as $ingrediente) {
                    $copia->ingredientes()->create($ingrediente->only(['ordem', 'texto', 'nome_busca']));
                }
                foreach ($original->passos()->get() as $passo) {
                    $copia->passos()->create($passo->only(['ordem', 'texto']));
                }
                $copia->definirTipos($original->tipos()->pluck('slug')->all());

                if ($original->foto) {
                    $copia->forceFill($this->copiarFoto($original, $copia, $criados))->save();
                }

                $this->originais->copiar($original, $copia); // por último: depois dela, nada mais pode falhar

                return $copia;
            });
        } catch (Throwable $erro) {
            // O banco se desfaz sozinho; os arquivos, não.
            Storage::disk('public')->delete($criados);

            throw $erro;
        }
    }

    /**
     * Mesmo padrão de nomes do SalvarFotoReceita.
     *
     * @param  list<string>  $criados  recebe o que for gravado no disco
     * @return array<string, string>
     */
    private function copiarFoto(Receita $original, Receita $copia, array &$criados): array
    {
        $base = "receitas/{$copia->id}-".Str::random(20);
        $novos = [];

        foreach (['foto' => "{$base}.jpg", 'foto_miniatura' => "{$base}-mini.jpg"] as $campo => $novo) {
            if (! $original->{$campo}) {
                continue;
            }
            $criados[] = $novo;
            if (! Storage::disk('public')->copy($original->{$campo}, $novo)) {
                throw ValidationException::withMessages(['livro_id' => 'Não consegui copiar a foto. Tente de novo.']);
            }
            $novos[$campo] = $novo;
        }

        return $novos;
    }
}
