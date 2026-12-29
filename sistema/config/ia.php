<?php

// A IA que monta a receita a partir do texto lido (Fase 7).
return [
    // Console da Anthropic > API Keys. Sem ela, os envios viram rascunho com o motivo.
    'chave' => env('ANTHROPIC_API_KEY'),

    // Data em que a chave vence (AAAA-MM-DD): o administrador é avisado 30 dias antes. Vazia, não avisa.
    'chave_vence_em' => env('IA_CHAVE_VENCE_EM'),

    'modelo' => 'claude-haiku-5-5',

    // Letra cursiva (C-128): o modelo de cima erra quantidades (pesquisa/relatorio-cursiva.md). A cota do mês conta
    // as chamadas deste modelo no uso_ia: ele não pode ser o mesmo de cima.
    'modelo_da_manuscrita' => 'claude-sonnet-5-6',

    // Preço de cada modelo em centavos de dólar por milhão de tokens (2026-12-29). Trocou o modelo, ponha o preço
    // dele. Acima do limite, se houver, a chamada inteira paga a faixa maior.
    'precos' => [
        'claude-haiku-5-5' => [
            'limite_da_entrada' => 100_000,
            'ate' => ['entrada' => 10, 'saida' => 50],
            'acima' => ['entrada' => 50, 'saida' => 250],
        ],
        'claude-sonnet-5-6' => ['ate' => ['entrada' => 200, 'saida' => 1000]],
    ],

    // Por tentativa; o SDK tenta mais uma vez. A soma cabe no --timeout da fila (180 s) com a leitura do link.
    'segundos' => 50,

    // A da letra cursiva tem uma tentativa só: vem depois da outra, e as duas cabem nos mesmos 180 s.
    'segundos_da_manuscrita' => 60,
];
