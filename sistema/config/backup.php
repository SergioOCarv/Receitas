<?php

// Backup diário do banco e das fotos (passo 70).
return [
    // Onde ficam as cópias. Na produção vem do producao/compose.yaml. Vazia (testes), o backup não roda.
    'pasta' => env('BACKUP_PASTA'),
];
