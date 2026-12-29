<script setup lang="ts">
// Marca da receita manuscrita, guardada só com a foto (C-125). Não é um tipo: não tem cor própria.
import { PenLine } from 'lucide-vue-next';
</script>

<template>
    <span class="inline-flex items-center gap-1 rounded-md bg-bb-texto px-[7px] py-0.5 text-[11.5px] font-bold leading-[1.4] text-bb-fundo">
        <PenLine class="h-3 w-3" aria-hidden="true" /> Letra cursiva
    </span>
</template>
