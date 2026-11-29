<script setup lang="ts">
// Bolinha do usuário (passo 24): a inicial do nome sobre uma cor da paleta dos tipos,
// sempre a mesma para a mesma pessoa. Com foto (passo 25), mostra a foto.
import { corDoTipo, TIPOS } from '@/lib/tipos';
import { computed } from 'vue';

const props = defineProps<{
    id: number;
    nome: string;
    foto?: string | null;
}>();

const inicial = computed(() => [...props.nome.trim()][0]?.toLocaleUpperCase('pt-BR') ?? '?');

// "Prato principal" fica de fora: é quase preto e sumiria no tema escuro.
const cores = TIPOS.filter((tipo) => tipo.slug !== 'prato-principal');
const cor = computed(() => corDoTipo(cores[props.id % cores.length].slug));
</script>

<template>
    <span class="grid shrink-0 place-items-center overflow-hidden rounded-full font-titulo text-white" :style="{ background: cor }">
        <img v-if="foto" :src="foto" alt="" class="h-full w-full object-cover" />
        <template v-else>{{ inicial }}</template>
    </span>
</template>
