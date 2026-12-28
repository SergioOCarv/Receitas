<script setup lang="ts">
// Layout do app (design, seção 9): "Bom Bocado" à esquerda; o botão de tema (C-113) e o menu da foto (C-124) à direita.
import BotaoTema from '@/components/BotaoTema.vue';
import MenuDaFoto from '@/components/MenuDaFoto.vue';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const usuario = computed(() => usePage<SharedData>().props.auth.user);
</script>

<template>
    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px]">
            <header class="flex items-center justify-between px-[18px] pb-1 pt-3">
                <h1 class="font-titulo text-[22px] tracking-tight">Bom Bocado</h1>
                <div class="flex items-center gap-2">
                    <BotaoTema />
                    <MenuDaFoto v-if="usuario" :usuario="usuario" />
                </div>
            </header>
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
