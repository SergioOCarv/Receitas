<script setup lang="ts">
// Tela inicial: as receitas dos livros da pessoa, a mais recente primeiro (passo 31).
// Busca, filtros e seletor de livro chegam na Fase 5.
import LogoBomBocado from '@/components/LogoBomBocado.vue';
import BotaoNovaReceita from '@/components/receitas/BotaoNovaReceita.vue';
import LinhaReceita from '@/components/receitas/LinhaReceita.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ItemDaLista } from '@/types/receitas';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    receitas: ItemDaLista[];
    proxima: number | null;
    status?: string | null;
}>();

const carregando = ref(false);

// A página seguinte vem só com a lista e o número da próxima; o Inertia junta ao fim.
function verMais() {
    if (!props.proxima) return;
    router.reload({
        only: ['receitas', 'proxima'],
        data: { page: props.proxima },
        onStart: () => (carregando.value = true),
        onFinish: () => (carregando.value = false),
    });
}

const destinoDa = (id: number) => (route().has('receitas.show') ? route('receitas.show', id) : undefined);
</script>

<template>
    <Head title="Suas receitas" />

    <AppLayout>
        <p v-if="status" role="status" class="mx-[18px] mt-2 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

        <div v-if="receitas.length === 0" class="flex flex-col items-center px-8 pt-[18vh] text-center">
            <LogoBomBocado class="mb-5 h-[72px] w-[72px] opacity-90" />
            <h2 class="font-titulo text-lg">Adicione sua primeira receita</h2>
            <p class="mt-2 text-[15px] text-bb-texto-suave">Toque no + aqui embaixo para escrever uma receita.</p>
        </div>

        <div v-else class="px-[18px] pb-28 pt-2">
            <LinhaReceita v-for="receita in receitas" :key="receita.id" :receita="receita" :href="destinoDa(receita.id)" />

            <button
                v-if="proxima"
                type="button"
                class="mt-5 h-12 w-full rounded-xl bg-bb-campo text-[15px] font-bold disabled:opacity-60"
                :disabled="carregando"
                @click="verMais"
            >
                {{ carregando ? 'Carregando…' : 'Ver mais' }}
            </button>
        </div>

        <BotaoNovaReceita />
    </AppLayout>
</template>
