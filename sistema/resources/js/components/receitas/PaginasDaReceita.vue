<script setup lang="ts">
// A foto da página em cima e o que foi lido dela embaixo, para comparar sem trocar de tela (passo 56b).
// No rascunho sem nada lido, a foto ocupa a tela toda.
import ListaDeIngredientes from '@/components/receitas/ListaDeIngredientes.vue';
import { compartilharImagens } from '@/lib/compartilharImagens';
import { buscarFotos } from '@/lib/fotosOriginais';
import { nomeDoArquivo } from '@/lib/imagemDaReceita';
import { barrado } from '@/lib/semInternet';
import type { ReceitaCompleta } from '@/types/receitas';
import { Check, LoaderCircle, Share2, X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogPortal, DialogRoot, DialogTitle } from 'radix-vue';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    paginas: string[];
    receita: ReceitaCompleta;
    /** Esperando a resposta do "Conferi". */
    enviando?: boolean;
    /** A foto da receita em letra cursiva (C-125): ocupa a tela toda, sem o que foi digitado e sem "Conferi", e pode ser compartilhada. */
    soAFoto?: boolean;
}>();

defineEmits<{ conferi: [] }>();

const aberta = defineModel<boolean>('aberta', { required: true });

// Compartilhar a foto (C-126). Como na imagem da receita, o Android pode pedir um segundo toque.
const buscando = ref(false);
const aviso = ref('');
let prontas: File[] | null = null;
async function compartilhar() {
    if (buscando.value || (!prontas && barrado())) return;
    buscando.value = true;
    aviso.value = '';
    try {
        const insistindo = prontas !== null;
        const fotos = prontas ?? (await buscarFotos(props.paginas, nomeDoArquivo(props.receita.titulo)));
        prontas = null;
        const resultado = await compartilharImagens(fotos, insistindo);
        if (resultado === 'tocar-de-novo') {
            prontas = fotos;
            aviso.value = 'A foto está pronta. Toque de novo no botão de compartilhar.';
        } else if (resultado === 'baixado') {
            aviso.value = fotos.length > 1 ? 'Fotos baixadas. Elas estão nos downloads do aparelho.' : 'Foto baixada. Ela está nos downloads do aparelho.';
        }
    } catch {
        aviso.value = 'Não consegui abrir a foto. Tente de novo.';
    } finally {
        buscando.value = false;
    }
}

const temTexto = computed(() => !props.soAFoto && (props.receita.ingredientes.length > 0 || props.receita.passos.length > 0));
const atual = ref(0);
/** A página aproximada; tocar de novo afasta. */
const ampliada = ref<number | null>(null);
watch(aberta, () => {
    atual.value = 0;
    ampliada.value = null;
    aviso.value = '';
    prontas = null;
});

function deslizou(evento: Event) {
    const fita = evento.target as HTMLElement;
    atual.value = Math.round(fita.scrollLeft / fita.clientWidth);
}

const dica = computed(() =>
    [
        props.paginas.length > 1 ? `Página ${atual.value + 1} de ${props.paginas.length} · deslize para o lado` : '',
        ampliada.value === null ? 'toque para aproximar' : 'toque para afastar',
    ]
        .filter(Boolean)
        .join(' · '),
);
</script>

<template>
    <DialogRoot v-model:open="aberta">
        <DialogPortal>
            <DialogContent class="fixed inset-0 z-50 flex flex-col bg-bb-fundo text-bb-texto outline-none" :aria-describedby="undefined">
                <DialogTitle class="sr-only">Página da receita {{ receita.titulo }}</DialogTitle>

                <div class="flex snap-x snap-mandatory overflow-x-auto bg-black" :class="temTexto ? 'h-[46dvh] flex-none' : 'min-h-0 flex-1'" @scroll.self.passive="deslizou">
                    <div v-for="(pagina, i) in paginas" :key="pagina" class="h-full w-full flex-none snap-center overflow-auto overscroll-contain">
                        <button
                            type="button"
                            class="block"
                            :class="ampliada === i ? 'w-[230%]' : 'h-full w-full'"
                            :aria-label="ampliada === i ? `Afastar a página ${i + 1}` : `Aproximar a página ${i + 1}`"
                            @click="ampliada = ampliada === i ? null : i"
                        >
                            <img :src="pagina" :alt="`Foto da página ${i + 1}`" class="text-white" :class="ampliada === i ? 'w-full' : 'h-full w-full object-contain'" />
                        </button>
                    </div>
                </div>
                <p class="flex-none py-1.5 text-center text-[12.5px] text-bb-texto-suave first-letter:uppercase">{{ dica }}</p>

                <div v-if="temTexto" class="min-h-0 flex-1 overflow-y-auto">
                    <div class="mx-auto w-full max-w-[520px] px-[18px] pb-4">
                        <template v-if="receita.ingredientes.length">
                            <h2 class="mb-1 font-titulo text-[14px]">Ingredientes</h2>
                            <ListaDeIngredientes :ingredientes="receita.ingredientes" />
                        </template>
                        <template v-if="receita.passos.length">
                            <h2 class="mb-1 mt-4 font-titulo text-[14px]">Modo de preparo</h2>
                            <ol class="list-decimal pl-5">
                                <li v-for="(passo, i) in receita.passos" :key="i" class="break-words py-1.5 text-[15px] leading-snug">{{ passo }}</li>
                            </ol>
                        </template>
                    </div>
                </div>

                <div v-if="receita.conferir && !soAFoto" class="flex-none border-t border-bb-divisoria">
                    <div class="mx-auto w-full max-w-[520px] px-[18px] pb-[max(14px,env(safe-area-inset-bottom))] pt-3">
                        <button
                            type="button"
                            class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
                            :disabled="enviando"
                            @click="$emit('conferi')"
                        >
                            <LoaderCircle v-if="enviando" class="h-5 w-5 animate-spin" aria-hidden="true" />
                            <Check v-else class="h-5 w-5" aria-hidden="true" /> Conferi
                        </button>
                    </div>
                </div>

                <div v-if="soAFoto" role="status" class="pointer-events-none absolute inset-x-3 top-[68px]">
                    <p v-if="aviso" class="mx-auto max-w-[520px] rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ aviso }}</p>
                </div>
                <button
                    v-if="soAFoto"
                    type="button"
                    class="absolute right-[68px] top-3 grid h-11 w-11 place-items-center rounded-full border-[1.5px] border-white bg-bb-laranja text-white"
                    aria-label="Compartilhar a foto"
                    :aria-busy="buscando"
                    @click="compartilhar"
                >
                    <LoaderCircle v-if="buscando" class="h-5 w-5 animate-spin" />
                    <Share2 v-else class="h-5 w-5" />
                </button>
                <DialogClose class="absolute right-3 top-3 grid h-11 w-11 place-items-center rounded-full bg-black/70 text-white" aria-label="Fechar">
                    <X class="h-6 w-6" />
                </DialogClose>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
