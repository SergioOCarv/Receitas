<script setup lang="ts">
// Ícone colorido da colher e da xícara (opção C, docs/prototipos/medidas.png).
// O leitor de tela lê a palavra original.
import type { Medida } from '@/lib/medidas';

defineProps<Medida>();
</script>

<template>
    <svg class="inline-block h-[21px] w-[21px] align-[-5px]" viewBox="0 0 24 24" role="img" :aria-label="palavra">
        <template v-if="medida === 'xicara'">
            <path d="M8 2.5c-1.2 1.4 1.2 2.2 0 3.8M12.5 2.5c-1.2 1.4 1.2 2.2 0 3.8" fill="none" stroke="#9aa3ad" stroke-width="1.6" stroke-linecap="round" />
            <path d="M17 10.5h1.6a3 3 0 0 1 0 6H16" fill="none" stroke="#2f8fe0" stroke-width="2.2" />
            <path d="M3 8.5h15V14a6.5 6.5 0 0 1-6.5 6.5h-2A6.5 6.5 0 0 1 3 14z" fill="#4fb3ff" />
            <path d="M2 22h17" stroke="#2f8fe0" stroke-width="2" stroke-linecap="round" />
        </template>
        <g v-else transform="rotate(45 12 12)">
            <rect x="10.4" y="10" width="3.2" height="13.5" rx="1.6" fill="#e8591b" />
            <ellipse cx="12" cy="6.5" rx="5.6" ry="6.5" fill="#ff8a3d" />
            <ellipse cx="10.4" cy="4.8" rx="1.7" ry="2.6" fill="#ffc48f" />
        </g>
    </svg>
</template>
