<script setup lang="ts">
// Layout do app (design, seção 9): "Bom Bocado" à esquerda; o botão de tema (C-113) e a bolinha do usuário à direita.
import BolinhaUsuario from '@/components/BolinhaUsuario.vue';
import BotaoTema from '@/components/BotaoTema.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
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
                    <Link v-if="usuario" :href="route('conta')" class="-mr-1 grid h-11 w-11 place-items-center rounded-full" aria-label="Minha conta">
                        <BolinhaUsuario :id="usuario.id" :nome="usuario.name" :foto="usuario.foto" class="h-[38px] w-[38px] text-[15px]" />
                    </Link>
                </div>
            </header>
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
