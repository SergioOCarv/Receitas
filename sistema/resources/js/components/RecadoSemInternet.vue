<script setup lang="ts">
// Recado no pé da tela quando a pessoa toca em algo que precisa de internet (passo 68).
import { recado } from '@/lib/semInternet';
</script>

<template>
    <!-- Acima dos botões fixos do pé da tela e das folhas (z-50). Não recebe toques. -->
    <div role="status" class="pointer-events-none fixed inset-x-0 bottom-[96px] z-[60] mx-auto w-full max-w-[520px] px-3.5">
        <p v-if="recado" class="rounded-xl bg-bb-botao px-4 py-3 text-[15px] leading-snug text-bb-botao-texto shadow-lg">{{ recado }}</p>
    </div>
</template>
