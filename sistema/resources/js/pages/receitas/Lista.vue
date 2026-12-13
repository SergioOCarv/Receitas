<script setup lang="ts">
// Tela inicial: as receitas dos livros da pessoa, a mais recente primeiro (passo 31), com
// busca por nome e ingrediente (passo 39). Filtros e seletor de livro vêm nos passos 40 e 41.
import LogoBomBocado from '@/components/LogoBomBocado.vue';
import BotaoNovaReceita from '@/components/receitas/BotaoNovaReceita.vue';
import CampoDeBusca from '@/components/receitas/CampoDeBusca.vue';
import LinhaReceita from '@/components/receitas/LinhaReceita.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { ItemDaLista } from '@/types/receitas';
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{
    receitas: ItemDaLista[];
    proxima: number | null;
    filtros: { busca: string };
    status?: string | null;
    desfazer?: number | null;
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

// A busca roda sozinha, 300 ms depois da última letra, e vai no endereço: voltar da receita
// traz a lista como estava.
const busca = ref(props.filtros.busca);
let enviada = props.filtros.busca;
let espera: ReturnType<typeof setTimeout> | undefined;

function buscar() {
    clearTimeout(espera);
    const texto = busca.value.trim();
    if (texto === enviada) return;
    enviada = texto;
    router.get(route('receitas.index'), texto ? { busca: texto } : {}, { preserveState: true, replace: true });
}

function esperarEBuscar(texto: string) {
    busca.value = texto;
    clearTimeout(espera);
    espera = setTimeout(buscar, 300);
}

// Quando a lista chega filtrada de outro jeito (o "Desfazer" volta sem busca), o campo acompanha.
watch(
    () => props.filtros.busca,
    (aplicada) => {
        if (aplicada !== enviada) busca.value = enviada = aplicada;
    },
);

// Quem toca numa receita antes dos 300 ms não pode ser puxado de volta para a lista.
const pararDeOuvir = router.on('before', () => clearTimeout(espera));
onBeforeUnmount(() => {
    clearTimeout(espera);
    pararDeOuvir();
});

function limparBusca() {
    busca.value = '';
    buscar();
}

// Quem ainda não tem receita nenhuma vê o convite para criar, sem o campo de busca.
const semNenhumaReceita = computed(() => props.receitas.length === 0 && props.filtros.busca === '');

// Restaura a receita que acabou de ser apagada.
function desfazerApagar(id: number) {
    router.post(route('receitas.restaurar', id));
}
</script>

<template>
    <Head title="Suas receitas" />

    <AppLayout>
        <div v-if="status" role="status" class="mx-[18px] mt-2 flex items-center gap-3 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">
            <span class="flex-1">{{ status }}</span>
            <button v-if="desfazer" type="button" class="-my-3 -mr-2 h-11 px-2 font-bold underline underline-offset-4" @click="desfazerApagar(desfazer)">
                Desfazer
            </button>
        </div>

        <div v-if="!semNenhumaReceita" class="px-[18px] pt-2.5">
            <CampoDeBusca :model-value="busca" @update:model-value="esperarEBuscar" @buscar="buscar" />
        </div>

        <div v-if="semNenhumaReceita" class="flex flex-col items-center px-8 pt-[18vh] text-center">
            <LogoBomBocado class="mb-5 h-[72px] w-[72px] opacity-90" />
            <h2 class="font-titulo text-lg">Adicione sua primeira receita</h2>
            <p class="mt-2 text-[15px] text-bb-texto-suave">Toque no + aqui embaixo para escrever uma receita.</p>
        </div>

        <div v-else-if="receitas.length === 0" class="flex flex-col items-center px-8 pt-[14vh] text-center">
            <h2 class="font-titulo text-lg">Nenhuma receita encontrada</h2>
            <p class="mt-2 break-words text-[15px] text-bb-texto-suave">Nada com “{{ filtros.busca }}” no nome ou nos ingredientes.</p>
            <button type="button" class="mt-5 h-12 rounded-xl bg-bb-campo px-6 text-[15px] font-bold" @click="limparBusca">Limpar busca</button>
        </div>

        <div v-else class="px-[18px] pb-28 pt-2">
            <LinhaReceita v-for="receita in receitas" :key="receita.id" :receita="receita" :href="route('receitas.show', receita.id)" />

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
