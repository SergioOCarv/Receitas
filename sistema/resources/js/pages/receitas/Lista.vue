<script setup lang="ts">
// Tela inicial: as receitas dos livros da pessoa, a mais recente primeiro (passo 31), com
// busca por nome e ingrediente (passo 39), filtros em chips (passo 40) e seletor de livro (41).
import LogoBomBocado from '@/components/LogoBomBocado.vue';
import PrecisaDeInternet from '@/components/PrecisaDeInternet.vue';
import BotaoNovaReceita from '@/components/receitas/BotaoNovaReceita.vue';
import CampoDeBusca from '@/components/receitas/CampoDeBusca.vue';
import ChipsDeFiltro from '@/components/receitas/ChipsDeFiltro.vue';
import LinhaReceita from '@/components/receitas/LinhaReceita.vue';
import SeletorDeLivro from '@/components/receitas/SeletorDeLivro.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { enderecoDaLista } from '@/lib/enderecoDaLista';
import { avisar, barrado, RECADO_DA_BUSCA } from '@/lib/semInternet';
import type { FiltrosDeChip, ItemDaLista, LivroDaLista, TipoDaReceita } from '@/types/receitas';
import { Head, router, usePage, usePoll } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps<{
    receitas: ItemDaLista[];
    proxima: number | null;
    filtros: FiltrosDeChip & { busca: string; livro: number | null };
    livros: LivroDaLista[];
    chips: { tipos: TipoDaReceita[]; rascunhos: number; cursiva: boolean };
    /** "Ana pôs você no livro Família.": o servidor manda cada um uma vez só. */
    avisos: string[];
    /** Quantos envios do Compartilhar ainda estão virando receita. */
    lendo: number;
    status?: string | null;
    desfazer?: number | null;
}>();

const carregando = ref(false);

// A página seguinte vem só com a lista e o número da próxima; o Inertia junta ao fim.
function verMais() {
    if (!props.proxima || barrado()) return;
    router.reload({
        only: ['receitas', 'proxima'],
        data: { page: props.proxima },
        onStart: () => (carregando.value = true),
        onFinish: () => (carregando.value = false),
    });
}

// A busca roda sozinha, 300 ms depois da última letra. Busca, filtros e livro vão no endereço:
// voltar da receita traz a lista como estava.
const busca = ref(props.filtros.busca);
const chips = ref<FiltrosDeChip>(soOsChips(props.filtros));
const livro = ref(props.filtros.livro);
let enviada = props.filtros.busca;
let espera: ReturnType<typeof setTimeout> | undefined;

function soOsChips({ tipo, favoritas, rascunhos, cursiva }: FiltrosDeChip): FiltrosDeChip {
    return { tipo, favoritas, rascunhos, cursiva };
}

// Uma visita comum (não parcial), que traz a lista inteira; só o "Ver mais" emenda.
function filtrar() {
    clearTimeout(espera);
    if (barrado(RECADO_DA_BUSCA)) return;
    enviada = busca.value.trim();
    const { tipo, favoritas, rascunhos, cursiva } = chips.value;
    router.get(
        route('receitas.index'),
        {
            ...(livro.value && { livro: livro.value }),
            ...(enviada && { busca: enviada }),
            ...(tipo && { tipo }),
            ...(favoritas && { favoritas: 1 }),
            ...(rascunhos && { rascunhos: 1 }),
            ...(cursiva && { cursiva: 1 }),
        },
        {
            preserveState: true,
            replace: true,
            // A rede caiu agora: veio a lista do celular, sem filtro.
            onSuccess: ({ props }) => props.semConexao && avisar(RECADO_DA_BUSCA),
        },
    );
}

function buscar() {
    clearTimeout(espera);
    if (busca.value.trim() !== enviada) filtrar();
}

function esperarEBuscar(texto: string) {
    busca.value = texto;
    clearTimeout(espera);
    espera = setTimeout(buscar, 300);
}

// O chip acende no toque, sem esperar o servidor: o toque seguinte soma com este.
function mudarChips(novos: FiltrosDeChip) {
    chips.value = novos;
    filtrar();
}

// Trocar de livro mantém a busca e os chips.
function mudarLivro(escolhido: number | null) {
    livro.value = escolhido;
    filtrar();
}

// Quando a lista chega filtrada de outro jeito (o "Desfazer" volta sem filtro), a tela acompanha.
watch(
    () => props.filtros,
    (aplicados) => {
        chips.value = soOsChips(aplicados);
        livro.value = aplicados.livro;
        if (aplicados.busca !== enviada) busca.value = enviada = aplicados.busca;
    },
);

const pagina = usePage();
watch(
    () => pagina.url,
    () => {
        const endereco = new URL(pagina.url, window.location.origin);
        endereco.searchParams.delete('page');
        enderecoDaLista.value = endereco.pathname + endereco.search;
    },
    { immediate: true },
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

function verTodas() {
    busca.value = '';
    mudarChips({ tipo: '', favoritas: false, rascunhos: false, cursiva: false });
}

// Enquanto houver envio sendo lido, pergunta de tempos em tempos só o número; quando um termina, traz a lista.
const { start: perguntar, stop: pararDePerguntar } = usePoll(4000, { only: ['lendo'] }, { autoStart: false });
watch(
    () => props.lendo,
    (agora, antes) => {
        if (agora) perguntar();
        else pararDePerguntar();
        if (antes !== undefined && agora < antes) {
            // Sem o reset, as receitas seriam emendadas no fim da lista.
            router.reload({ only: ['receitas', 'proxima', 'chips', 'avisos'], reset: ['receitas'], data: { page: 1 } });
        }
    },
    { immediate: true },
);

// Os avisos chegam uma vez só: ficam na tela mesmo quando a lista se atualiza.
const avisosNaTela = ref([...props.avisos]);
watch(
    () => props.avisos,
    (novos) => avisosNaTela.value.push(...novos.filter((novo) => !avisosNaTela.value.includes(novo))),
);

const temChip = computed(() => !!(props.filtros.tipo || props.filtros.favoritas || props.filtros.rascunhos || props.filtros.cursiva));

// Quem ainda não tem receita nenhuma vê o convite para criar, sem busca, seletor nem chips.
const semNenhumaReceita = computed(() => props.receitas.length === 0 && props.filtros.busca === '' && !temChip.value && !props.filtros.livro);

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

        <p v-for="aviso in avisosNaTela" :key="aviso" role="status" class="mx-[18px] mt-2 break-words rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">
            {{ aviso }}
        </p>

        <p v-if="lendo" role="status" class="mx-[18px] mt-2 flex items-center gap-3 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">
            <LoaderCircle class="h-5 w-5 flex-none animate-spin" aria-hidden="true" />
            {{ lendo === 1 ? 'Lendo 1 receita…' : `Lendo ${lendo} receitas…` }}
        </p>

        <PrecisaDeInternet v-if="!semNenhumaReceita" :recado="RECADO_DA_BUSCA">
            <div class="px-[18px] pt-2.5">
                <CampoDeBusca :model-value="busca" @update:model-value="esperarEBuscar" @buscar="buscar" />
            </div>
            <SeletorDeLivro v-if="livros.length > 1" :livros="livros" :escolhido="livro" @escolher="mudarLivro" />
            <ChipsDeFiltro :tipos="props.chips.tipos" :rascunhos="props.chips.rascunhos" :cursiva="props.chips.cursiva" :filtros="chips" @mudar="mudarChips" />
        </PrecisaDeInternet>

        <div v-if="semNenhumaReceita" class="flex flex-col items-center px-8 pt-[18vh] text-center">
            <LogoBomBocado class="mb-5 h-[72px] w-[72px] opacity-90" />
            <h2 class="font-titulo text-lg">Adicione sua primeira receita</h2>
            <p class="mt-2 text-[15px] text-bb-texto-suave">Toque no + aqui embaixo para escrever uma receita.</p>
        </div>

        <div v-else-if="receitas.length === 0 && temChip" class="flex flex-col items-center px-8 pt-[14vh] text-center">
            <h2 class="font-titulo text-lg">Nenhuma receita neste filtro</h2>
            <button type="button" class="mt-5 h-12 rounded-xl bg-bb-campo px-6 text-[15px] font-bold" @click="verTodas">Ver todas</button>
        </div>

        <div v-else-if="receitas.length === 0 && !filtros.busca" class="flex flex-col items-center px-8 pt-[14vh] text-center">
            <h2 class="font-titulo text-lg">Nenhuma receita neste livro</h2>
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

        <BotaoNovaReceita :livro="filtros.livro" />
    </AppLayout>
</template>
