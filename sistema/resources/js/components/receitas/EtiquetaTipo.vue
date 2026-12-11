<script setup lang="ts">
// Etiqueta de um tipo, cheia da cor dele (design 9, "Cor por tipo").
import { corDoTipo } from '@/lib/tipos';

defineProps<{
    slug: string;
    nome: string;
}>();
</script>

<template>
    <span class="inline-block rounded-md px-[7px] py-0.5 text-[11.5px] font-bold leading-[1.4] text-white" :style="{ background: corDoTipo(slug) }">
        {{ nome }}
    </span>
</template>
