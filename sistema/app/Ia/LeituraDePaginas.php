<?php

namespace App\Ia;

use App\Leitura\FalhaDeLeitura;

/** O que a IA achou nas fotos das páginas (passo 55a), conferido de novo aqui. */
final readonly class LeituraDePaginas
{
    public const OK = 'ok';

    public const INCOMPLETA = 'incompleta';

    /** Escrita à mão: quem lê é o ExtratorDeReceita::daManuscrita, e a foto original fica com a receita (C-125 e C-128). */
    public const MANUSCRITA = 'manuscrita';

    /** Cada situação, com o motivo do rascunho para quando a IA não explicar. */
    private const SITUACOES = [
        self::OK => '',
        self::INCOMPLETA => 'A receita está incompleta na foto.',
        'ilegivel' => 'Não deu para ler a foto. Tire outra, com boa luz e mais perto da página.',
        self::MANUSCRITA => 'O app não conseguiu ler a letra cursiva.',
        'sem_receita' => 'O app não achou uma receita nessa foto.',
    ];

    /** P59. */
    private const MAXIMO_DE_RECEITAS = 3;

    /** @param  list<ReceitaExtraida>  $receitas  completas quando a situação é "ok" */
    private function __construct(
        public string $situacao,
        public string $explicacao,
        public array $receitas,
        public bool $manuscrita = false,
    ) {}

    /** Letra cursiva que não deu para ler: a foto fica do mesmo jeito. */
    public static function manuscritaSemLer(string $motivo): self
    {
        return new self(self::MANUSCRITA, $motivo, [], true);
    }

    /** Formato pedido à IA (JSON Schema). */
    public static function formato(bool $manuscrita = false): array
    {
        // Quem lê a letra cursiva não pode devolver "é manuscrita".
        $situacoes = array_diff(array_keys(self::SITUACOES), $manuscrita ? [self::MANUSCRITA] : []);

        return [
            'type' => 'object',
            'properties' => [
                'situacao' => ['type' => 'string', 'enum' => array_values($situacoes)],
                'explicacao' => ['type' => 'string'],
                'receitas' => ['type' => 'array', 'items' => ReceitaExtraida::formatoDaPagina()],
            ],
            'required' => ['situacao', 'explicacao', 'receitas'],
            'additionalProperties' => false,
        ];
    }

    /** @throws FalhaDeLeitura quando a resposta veio fora do formato */
    public static function daResposta(mixed $resposta, bool $manuscrita = false): self
    {
        $situacao = $resposta['situacao'] ?? null;
        $explicacao = $resposta['explicacao'] ?? null;
        $lidas = $resposta['receitas'] ?? null;
        if (! is_string($situacao) || ! isset(self::SITUACOES[$situacao]) || ! is_string($explicacao) || ! is_array($lidas)) {
            throw ReceitaExtraida::defeito();
        }

        $receitas = [];
        if (in_array($situacao, [self::OK, self::INCOMPLETA], true)) {
            $receitas = array_filter(array_map(ReceitaExtraida::daPagina(...), array_values($lidas)), fn (ReceitaExtraida $r) => $r->ingredientes || $r->passos);
        }

        if ($situacao === self::OK) {
            if ($receitas === []) {
                throw ReceitaExtraida::defeito();
            }
            // Havendo uma completa, as cortadas são ignoradas (P59).
            $completas = array_filter($receitas, fn (ReceitaExtraida $r) => $r->ingredientes && $r->passos);
            $situacao = $completas ? self::OK : self::INCOMPLETA;
            $receitas = $completas ?: $receitas;
        }

        $explicacao = mb_substr(trim(preg_replace('/\s+/u', ' ', $explicacao)), 0, 250);

        return new self(
            $situacao,
            $situacao === self::OK ? '' : ($explicacao ?: self::SITUACOES[$situacao]),
            array_slice(array_values($receitas), 0, self::MAXIMO_DE_RECEITAS),
            $manuscrita || $situacao === self::MANUSCRITA,
        );
    }
}
