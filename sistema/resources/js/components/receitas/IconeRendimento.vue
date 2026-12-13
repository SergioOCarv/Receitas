<script setup lang="ts">
// Ícones das porções (prato com tampa sobre a mão) e do tempo (relógio com seta), nas cores do app
// (opção 1, docs/prototipos/porcoes-tempo.png).
defineProps<{ nome: 'porcoes' | 'tempo' }>();
</script>

<template>
    <svg class="h-[22px] w-[22px] flex-none" viewBox="0 0 24 24" role="img" :aria-label="nome === 'porcoes' ? 'Porções' : 'Tempo'">
        <template v-if="nome === 'porcoes'">
            <g fill="#ff6b2c">
                <circle cx="12" cy="3.6" r="1.6" />
                <path d="M3.5 13a8.5 8.5 0 0 1 17 0z" />
                <rect x="1.8" y="13.6" width="20.4" height="2" rx="1" />
            </g>
            <path d="M6.4 9.8A6.4 6.4 0 0 1 9.6 7" fill="none" stroke="#ffc48f" stroke-width="1.4" stroke-linecap="round" />
            <path
                d="M2 18.2l2.3-1 3.2 3.6-2.3 1.9zM5.3 17.2c2-1.2 4-.9 5.8.1h3.3c1.2 0 1.4 1.7.2 1.9l-2.5.3 4.2.1 3.5-2.1c1.3-.7 2.4.8 1.3 1.8l-4 3.2c-.7.5-1.4.7-2.3.6l-6.2-.6z"
                fill="#2f8fe0"
            />
        </template>
        <template v-else>
            <path d="M21.2 10.2A9.4 9.4 0 1 1 17 4.2" fill="none" stroke="#2f8fe0" stroke-width="2.3" stroke-linecap="round" />
            <path d="M19.8 2.4l.4 6.3-6.2-.8z" fill="#2f8fe0" />
            <path d="M9.2 7.4l3 5.8 4.3-1.8" fill="none" stroke="#ff6b2c" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
        </template>
    </svg>
</template>
