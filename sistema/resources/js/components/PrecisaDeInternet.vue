<script setup lang="ts">
// Sem internet, o conteúdo fica apagado e não responde; tocar nele mostra o recado (passo 68).
import { barrado, semInternet } from '@/lib/semInternet';

defineProps<{ recado?: string }>();
</script>

<template>
    <!-- Com o `inert`, o toque passa pelo conteúdo e chega aqui. -->
    <div @click="barrado(recado)">
        <div :inert="semInternet" :class="{ 'opacity-40': semInternet }"><slot /></div>
    </div>
</template>
