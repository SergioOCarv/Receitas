<script setup lang="ts">
// Layout das telas de conta (login, esqueci a senha, convite): logo da rosquinha,
// título em Unbounded e o conteúdo numa coluna de até 400 px (plano, regras da Fase 3).
import LogoBomBocado from '@/components/LogoBomBocado.vue';

defineProps<{
    titulo: string;
    descricao?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col items-center bg-bb-fundo px-6 pb-10 pt-[12vh] text-bb-texto">
        <div class="w-full max-w-[400px]">
            <div class="mb-8 flex flex-col items-center text-center">
                <LogoBomBocado class="mb-4 h-[76px] w-[76px]" />
                <p class="font-titulo text-[26px] leading-tight tracking-tight">Bom Bocado</p>
                <h1 class="mt-6 font-titulo text-lg">{{ titulo }}</h1>
                <p v-if="descricao" class="mt-1.5 text-[15px] text-bb-texto-suave">{{ descricao }}</p>
            </div>
            <slot />
        </div>
    </div>
</template>
