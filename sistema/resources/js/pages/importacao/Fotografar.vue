<script setup lang="ts">
// Fotografar receita (passo 56a): até 4 páginas da mesma receita, que a fila do servidor lê.
// Layout: opção 1 de docs/prototipos/fotografar-receita.png, com a miniatura abrindo em tela cheia.
import FolhaDeLivros from '@/components/livros/FolhaDeLivros.vue';
import EscolhaDeFoto from '@/components/receitas/EscolhaDeFoto.vue';
import { reduzirFoto } from '@/lib/reduzirFoto';
import type { LivroDaLista } from '@/types/receitas';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, LoaderCircle, X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogPortal, DialogRoot, DialogTitle } from 'radix-vue';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps<{ livros: LivroDaLista[]; livroInicial: number }>();

const MAXIMO = 4;

interface Pagina {
    arquivo: File;
    endereco: string;
    /** HEIC: nem todo navegador mostra. O servidor lê do mesmo jeito. */
    semPrevia: boolean;
}

const paginas = ref<Pagina[]>([]);
/** Fotos ainda sendo reduzidas no celular. */
const preparando = ref(0);
const aviso = ref('');
const form = useForm({ envio: '', livro_id: props.livroInicial, fotos: [] as File[] });

const ocupadas = computed(() => paginas.value.length + preparando.value);
const cheia = computed(() => ocupadas.value >= MAXIMO);
const erro = computed(() => aviso.value || Object.values(form.errors)[0] || '');

// Mudou o que vai ser enviado: é outro envio. O mesmo número faz o servidor ignorar a repetição.
function mudou() {
    form.envio = '';
    form.clearErrors();
    aviso.value = '';
}

async function escolher(evento: Event) {
    const entrada = evento.target as HTMLInputElement;
    const escolhidas = [...(entrada.files ?? [])];
    entrada.value = ''; // para poder escolher de novo a foto que foi removida
    if (!escolhidas.length) return;

    mudou();
    const cabem = escolhidas.slice(0, MAXIMO - ocupadas.value);
    if (cabem.length < escolhidas.length) aviso.value = `Cabem até ${MAXIMO} fotos. As que sobraram ficaram de fora.`;

    preparando.value += cabem.length;
    // Uma por vez: fotos grandes abertas juntas podem esgotar a memória do celular.
    for (const foto of cabem) {
        const arquivo = await reduzirFoto(foto);
        preparando.value--;
        if (!saiu) paginas.value.push({ arquivo, endereco: URL.createObjectURL(arquivo), semPrevia: false });
    }
}

function remover(indice: number) {
    mudou();
    URL.revokeObjectURL(paginas.value.splice(indice, 1)[0].endereco);
}

const aberta = ref<number | null>(null);
const ampliada = ref(false);
function abrir(indice: number) {
    if (paginas.value[indice].semPrevia) return;
    ampliada.value = false;
    aberta.value = indice;
}

const escolhendoLivro = ref(false);
const livroEscolhido = computed(() => props.livros.find((livro) => livro.id === form.livro_id));
function escolherLivro(livro: number | null) {
    mudou();
    form.livro_id = livro!;
    escolhendoLivro.value = false;
}

function enviar() {
    if (form.processing || preparando.value || !paginas.value.length) return;
    aviso.value = '';
    form.envio ||= crypto.randomUUID();
    form.fotos = paginas.value.map((pagina) => pagina.arquivo);
    form.post(route('importacoes.store'), { forceFormData: true, replace: true, preserveScroll: true });
}

// Sem internet ou com o servidor fora do ar: as fotos continuam na tela para tentar de novo.
const naoChegou = (evento: Event) => {
    evento.preventDefault();
    aviso.value = 'Não consegui enviar. Confira a internet e tente de novo.';
};
const pararDeOuvir = [router.on('exception', naoChegou), router.on('invalid', naoChegou)];

let saiu = false;
onBeforeUnmount(() => {
    saiu = true;
    pararDeOuvir.forEach((parar) => parar());
    paginas.value.forEach((pagina) => URL.revokeObjectURL(pagina.endereco));
});
</script>

<template>
    <Head title="Fotografar receita" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <main class="mx-auto flex min-h-svh w-full max-w-[520px] flex-col px-[18px] pb-[max(14px,env(safe-area-inset-bottom))]">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('receitas.index')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[20px] tracking-tight">Fotografar receita</h1>
            </header>

            <p class="mb-3 text-[15px] leading-snug text-bb-texto-suave">
                Página inteira, com boa luz e sem sombra. Até {{ MAXIMO }} fotos da mesma receita.
            </p>

            <ol class="mb-3 grid grid-cols-2 gap-2.5">
                <li v-for="(pagina, i) in paginas" :key="pagina.endereco" class="relative h-[158px] overflow-hidden rounded-xl bg-bb-campo">
                    <button type="button" class="block h-full w-full" :aria-label="`Ver a página ${i + 1}`" @click="abrir(i)">
                        <img v-if="!pagina.semPrevia" :src="pagina.endereco" alt="" class="h-full w-full object-cover object-top" @error="pagina.semPrevia = true" />
                        <span v-else class="block break-all px-3 pt-6 text-[13px]">{{ pagina.arquivo.name }}</span>
                    </button>
                    <span class="pointer-events-none absolute left-2 top-2 grid h-7 w-7 place-items-center rounded-full bg-black/70 text-[13px] font-bold text-white">
                        {{ i + 1 }}
                    </span>
                    <button
                        type="button"
                        class="absolute right-0 top-0 grid h-11 w-11 place-items-center"
                        :aria-label="`Remover a página ${i + 1}`"
                        :disabled="form.processing"
                        @click="remover(i)"
                    >
                        <span class="grid h-7 w-7 place-items-center rounded-full bg-black/70 text-white"><X class="h-4 w-4" :stroke-width="3" /></span>
                    </button>
                </li>
                <li
                    v-for="n in MAXIMO - paginas.length"
                    :key="`vaga-${n}`"
                    class="grid h-[158px] place-items-center rounded-xl border-2 border-dashed border-bb-texto-suave/40 text-[14px] font-bold text-bb-texto-suave"
                >
                    <LoaderCircle v-if="n <= preparando" class="h-6 w-6 animate-spin" aria-label="Preparando a foto" />
                    <template v-else>{{ paginas.length + n }}</template>
                </li>
            </ol>

            <EscolhaDeFoto varias :desativada="cheia || form.processing" @escolher="escolher" />

            <p v-if="erro" role="alert" class="mt-3 text-[14px] text-red-600 dark:text-red-400">{{ erro }}</p>

            <div class="mt-auto grid gap-3 pt-6">
                <p v-if="livros.length > 1" class="flex items-center gap-1.5 text-[14px] text-bb-texto-suave">
                    <span class="truncate">
                        Vai para <b class="text-bb-texto">{{ livroEscolhido?.nome }}</b>
                    </span>
                    <button
                        type="button"
                        class="-my-2 flex-none px-2 py-3 font-bold text-bb-texto underline"
                        aria-label="Trocar o livro"
                        :disabled="form.processing"
                        @click="escolhendoLivro = true"
                    >
                        Trocar
                    </button>
                </p>
                <div v-if="form.progress" class="h-1.5 overflow-hidden rounded-full bg-bb-campo">
                    <div class="h-full bg-bb-laranja transition-all" :style="{ width: `${form.progress.percentage ?? 0}%` }" />
                </div>
                <button
                    type="button"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-40"
                    :disabled="!paginas.length || preparando > 0 || form.processing"
                    @click="enviar"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    {{ form.processing ? 'Enviando…' : 'Ler receita' }}
                </button>
            </div>
        </main>

        <FolhaDeLivros v-model:aberta="escolhendoLivro" titulo="Guardar em" :livros="livros" :escolhido="form.livro_id" @escolher="escolherLivro" />

        <!-- A página em tela cheia, para conferir se a letra ficou nítida. Tocar aproxima. -->
        <DialogRoot :open="aberta !== null" @update:open="aberta = null">
            <DialogPortal>
                <DialogContent v-if="aberta !== null" class="fixed inset-0 z-50 overflow-auto bg-black outline-none" :aria-describedby="undefined">
                    <DialogTitle class="sr-only">Página {{ aberta + 1 }}</DialogTitle>
                    <button
                        type="button"
                        class="block"
                        :class="ampliada ? 'w-[250%]' : 'h-full w-full'"
                        :aria-label="ampliada ? 'Afastar' : 'Aproximar'"
                        @click="ampliada = !ampliada"
                    >
                        <img :src="paginas[aberta].endereco" alt="" :class="ampliada ? 'w-full' : 'h-full w-full object-contain'" />
                    </button>
                    <DialogClose class="fixed right-3 top-3 grid h-11 w-11 place-items-center rounded-full bg-black/70 text-white" aria-label="Fechar">
                        <X class="h-6 w-6" />
                    </DialogClose>
                </DialogContent>
            </DialogPortal>
        </DialogRoot>
    </div>
</template>
