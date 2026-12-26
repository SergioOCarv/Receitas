<?php

// A IA que monta a receita a partir do texto lido (Fase 7).
return [
    // Console da Anthropic > API Keys. Sem ela, os envios viram rascunho com o motivo.
    'chave' => env('ANTHROPIC_API_KEY'),

    'modelo' => 'claude-haiku-5-5',

    // Por tentativa; o SDK tenta mais uma vez. A soma cabe no --timeout da fila (180 s) com a leitura do link.
    'segundos' => 50,
];
