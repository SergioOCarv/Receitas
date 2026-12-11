<script setup lang="ts">
// Botão "+" redondo no canto de baixo: leva ao formulário de receita nova (passo 32).
import { Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';

// O formulário chega no passo 32; até lá o botão aparece, mas não leva a lugar nenhum.
const destino = route().has('receitas.create') ? route('receitas.create') : undefined;
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 bottom-0 mx-auto flex w-full max-w-[520px] justify-end px-[18px] pb-[max(22px,env(safe-area-inset-bottom))]">
        <component
            :is="destino ? Link : 'span'"
            :href="destino"
            class="pointer-events-auto grid h-[58px] w-[58px] place-items-center rounded-full bg-bb-botao text-bb-botao-texto shadow-lg"
            aria-label="Nova receita"
        >
            <Plus class="h-7 w-7" :stroke-width="2.5" />
        </component>
    </div>
</template>
