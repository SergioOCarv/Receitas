<?php

// A IA que monta a receita a partir do texto lido (Fase 7).
return [
    // Console da Anthropic > API Keys. Sem ela, os envios viram rascunho com o motivo.
    'chave' => env('ANTHROPIC_API_KEY'),

    // Data em que a chave vence (AAAA-MM-DD): o administrador é avisado 30 dias antes. Vazia, não avisa.
    'chave_vence_em' => env('IA_CHAVE_VENCE_EM'),

    'modelo' => 'claude-haiku-5-5',

    // Preço desse modelo em centavos de dólar por milhão de tokens (platform.claude.com, 2026-12-26).
    // Trocou o modelo, troque os preços. Acima do limite, a chamada inteira paga a faixa maior.
    'precos' => [
        'limite_da_entrada' => 100_000,
        'ate' => ['entrada' => 10, 'saida' => 50],
        'acima' => ['entrada' => 50, 'saida' => 250],
    ],

    // Por tentativa; o SDK tenta mais uma vez. A soma cabe no --timeout da fila (180 s) com a leitura do link.
    'segundos' => 50,
];
