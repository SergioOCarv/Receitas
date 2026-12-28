<?php

namespace App\Ia;

use App\Leitura\FalhaDeLeitura;
use App\Support\Tipos;

/**
 * A receita que a IA devolveu, conferida de novo aqui: a resposta é conteúdo de fora. Os tamanhos
 * são os mesmos do ReceitaRequest.
 */
final readonly class ReceitaExtraida
{
    private const MAXIMO_DE_TIPOS = 4;

    /**
     * @param  list<string>  $ingredientes
     * @param  list<string>  $passos
     * @param  list<string>  $tipos  o primeiro é o principal, que dá a cor
     * @param  list<string>  $trechosDuvidosos  o que não deu para ler direito na foto
     */
    private function __construct(
        public string $titulo,
        public ?string $descricao,
        public ?string $porcoes,
        public ?string $tempo,
        public array $ingredientes,
        public array $passos,
        public array $tipos,
        public ?string $idioma,
        public bool $tituloDeduzido = false,
        public array $trechosDuvidosos = [],
        public bool $preparoIncompleto = false,
    ) {}

    /** Formato pedido à IA (JSON Schema). */
    public static function formato(): array
    {
        return self::objeto(['eh_receita' => ['type' => 'boolean'], ...self::campos(), 'preparo_incompleto' => ['type' => 'boolean']]);
    }

    /** O de cada receita lida de uma foto (LeituraDePaginas). */
    public static function formatoDaPagina(): array
    {
        return self::objeto([
            ...self::campos(),
            'titulo_deduzido' => ['type' => 'boolean'],
            'trechos_duvidosos' => ['type' => 'array', 'items' => ['type' => 'string']],
        ]);
    }

    private static function campos(): array
    {
        $texto = ['type' => 'string'];
        $lista = ['type' => 'array', 'items' => $texto];

        return [
            'titulo' => $texto,
            'descricao' => $texto,
            'porcoes' => $texto,
            'tempo' => $texto,
            'ingredientes' => $lista,
            'passos' => $lista,
            'tipos' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => array_keys(Tipos::TODOS)]],
            'idioma_original' => $texto,
        ];
    }

    private static function objeto(array $campos): array
    {
        return ['type' => 'object', 'properties' => $campos, 'required' => array_keys($campos), 'additionalProperties' => false];
    }

    /** @throws FalhaDeLeitura */
    public static function daResposta(mixed $resposta): self
    {
        self::conferirFormato($resposta, self::formato());
        $receita = $resposta['eh_receita'] ? self::montar($resposta, preparoIncompleto: $resposta['preparo_incompleto']) : null;

        if (! $receita?->ingredientes && ! $receita?->passos) {
            throw new SemReceita('O app não achou uma receita nesse link.');
        }

        return $receita;
    }

    /** @throws FalhaDeLeitura */
    public static function daPagina(mixed $resposta): self
    {
        self::conferirFormato($resposta, self::formatoDaPagina());

        return self::montar($resposta, $resposta['titulo_deduzido'], self::linhas($resposta['trechos_duvidosos'], 10, 200));
    }

    private static function montar(array $resposta, bool $tituloDeduzido = false, array $trechosDuvidosos = [], bool $preparoIncompleto = false): self
    {
        $passos = self::linhas($resposta['passos'], 60, 2000);

        return new self(
            self::texto($resposta['titulo'], 120) ?? throw self::defeito(),
            self::texto($resposta['descricao'], 1000),
            self::texto($resposta['porcoes'], 40),
            self::texto($resposta['tempo'], 40),
            self::linhas($resposta['ingredientes'], 100, 300),
            $passos,
            array_slice(array_values(array_unique(array_intersect($resposta['tipos'], array_keys(Tipos::TODOS)))), 0, self::MAXIMO_DE_TIPOS),
            preg_match('/^[a-z]{2,3}(?:-[A-Za-z]{2,4})?$/D', $resposta['idioma_original']) ? $resposta['idioma_original'] : null,
            $tituloDeduzido,
            $trechosDuvidosos,
            $preparoIncompleto || ! $passos,
        );
    }

    /** Para o aviso de conferência; nulo quando a leitura não deixou dúvida. */
    public function duvidas(): ?array
    {
        return $this->tituloDeduzido || $this->trechosDuvidosos
            ? ['titulo' => $this->tituloDeduzido, 'trechos' => $this->trechosDuvidosos]
            : null;
    }

    public static function defeito(): FalhaDeLeitura
    {
        return new FalhaDeLeitura('A leitura da receita veio com defeito. Tente de novo.');
    }

    /** No formato do App\Acoes\SalvarReceita, com um item por linha. */
    public function dados(): array
    {
        return [
            'titulo' => $this->titulo,
            'descricao' => $this->descricao,
            'porcoes' => $this->porcoes,
            'tempo' => $this->tempo,
            'ingredientes' => implode("\n", $this->ingredientes),
            'passos' => implode("\n", $this->passos),
            'tipos' => $this->tipos,
        ];
    }

    private static function conferirFormato(mixed $resposta, array $formato): void
    {
        foreach ($formato['properties'] as $campo => ['type' => $tipo]) {
            $valor = $resposta[$campo] ?? null;
            $certo = match ($tipo) {
                'boolean' => is_bool($valor),
                'string' => is_string($valor),
                'array' => is_array($valor) && array_is_list($valor) && array_filter($valor, 'is_string') === $valor,
            };

            if (! $certo) {
                throw self::defeito();
            }
        }
    }

    /** Numa linha só, porque o SalvarReceita separa os itens por linha. */
    private static function texto(string $texto, int $maximo): ?string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));

        return $texto === '' ? null : trim(mb_substr($texto, 0, $maximo));
    }

    /** @return list<string> */
    private static function linhas(array $linhas, int $maximo, int $porLinha): array
    {
        $cheias = array_filter(array_map(fn (string $linha) => self::texto($linha, $porLinha), $linhas));

        return array_slice(array_values($cheias), 0, $maximo);
    }
}
