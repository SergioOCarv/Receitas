<script setup lang="ts">
// "Apagadas recentemente" (passo 34a, P47): restaurar ou apagar de vez.
import CapaSemFoto from '@/components/receitas/CapaSemFoto.vue';
import { voltarDaConta } from '@/lib/voltarDaConta';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    receitas: { id: number; titulo: string; miniatura: string | null; tipo: string | null; dias: number }[];
    status?: string | null;
}>();

const restaurando = ref<number | null>(null);

function restaurar(id: number) {
    router.post(route('receitas.restaurar', id), {}, { onStart: () => (restaurando.value = id), onFinish: () => (restaurando.value = null) });
}

const botao = 'flex h-11 items-center justify-center rounded-xl bg-bb-campo px-4 text-sm font-bold disabled:opacity-60';
</script>

<template>
    <Head title="Apagadas recentemente" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="voltarDaConta()" class="-ml-2 grid h-11 w-11 flex-none place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[17px] tracking-tight">Apagadas recentemente</h1>
            </header>

            <p v-if="status" role="status" class="mb-2 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

            <p v-if="receitas.length === 0" class="px-4 pt-[18vh] text-center text-[15px] text-bb-texto-suave">Nada apagado nos últimos 30 dias</p>

            <ul v-else>
                <li v-for="receita in receitas" :key="receita.id" class="flex gap-3.5 border-b border-bb-divisoria py-3">
                    <img v-if="receita.miniatura" :src="receita.miniatura" alt="" class="h-[68px] w-[68px] flex-none rounded-2xl object-cover" />
                    <CapaSemFoto v-else :tipo="receita.tipo ?? undefined" rosquinha="left-[5px] top-[5px] w-[58px] opacity-85" class="h-[68px] w-[68px] flex-none rounded-2xl" />

                    <div class="min-w-0 flex-1">
                        <h2 class="break-words text-base font-bold leading-snug">{{ receita.titulo }}</h2>
                        <p class="text-[13px] text-bb-texto-suave">some em {{ receita.dias }} {{ receita.dias === 1 ? 'dia' : 'dias' }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button type="button" :class="botao" :disabled="restaurando === receita.id" @click="restaurar(receita.id)">Restaurar</button>
                            <Link :href="route('receitas.confirmar-de-vez', receita.id)" :class="botao" class="text-red-600 dark:text-red-400">
                                Apagar de vez
                            </Link>
                        </div>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</template>
