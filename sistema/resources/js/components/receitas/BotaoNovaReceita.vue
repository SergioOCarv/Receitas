<script setup lang="ts">
// Botão "+" redondo no canto de baixo: leva ao formulário de receita nova (passo 32).
import { Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';

// O livro escolhido no seletor da lista já vem marcado no formulário (P54).
defineProps<{ livro: number | null }>();
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 bottom-0 mx-auto flex w-full max-w-[520px] justify-end px-[18px] pb-[max(22px,env(safe-area-inset-bottom))]">
        <Link
            :href="route('receitas.create', livro ? { livro } : {})"
            class="pointer-events-auto grid h-[58px] w-[58px] place-items-center rounded-full bg-bb-botao text-bb-botao-texto shadow-lg"
            aria-label="Nova receita"
        >
            <Plus class="h-7 w-7" :stroke-width="2.5" />
        </Link>
    </div>
</template>
