<script setup lang="ts">
// "Lida de uma foto" (P58, passo 56b): cartão da opção 1 de docs/prototipos/conferir-receita.png.
// Todos os participantes do livro veem; os botões, só quem pode editar.
import { Check, CircleAlert, FileText, LoaderCircle } from 'lucide-vue-next';

defineProps<{
    duvidas: { titulo: boolean; trechos: string[] };
    pode: boolean;
    /** Falso na cópia e quando quem mandou a foto excluiu a conta. */
    temPagina: boolean;
    enviando: boolean;
}>();

defineEmits<{ ver: []; conferi: [] }>();

const botao = 'flex h-11 items-center justify-center gap-2 rounded-xl text-[14px] font-bold disabled:opacity-60';
</script>

<template>
    <section
        class="mt-3.5 rounded-2xl bg-[color-mix(in_srgb,var(--bb-laranja)_13%,var(--bb-fundo))] p-4 text-[14px] leading-snug"
        aria-labelledby="titulo-conferencia"
    >
        <h2 id="titulo-conferencia" class="flex items-center gap-2 text-[15px] font-bold">
            <CircleAlert class="h-5 w-5 flex-none text-bb-laranja" aria-hidden="true" /> Lida de uma foto
        </h2>
        <p class="mt-1">
            {{ !pode ? 'As quantidades ainda não foram conferidas.' : temPagina ? 'Confira as quantidades com a página.' : 'Confira as quantidades.' }}
        </p>
        <ul v-if="duvidas.titulo || duvidas.trechos.length" class="mt-1.5 list-disc space-y-0.5 break-words pl-[18px]">
            <li v-if="duvidas.titulo">O título não aparecia inteiro, e o app deduziu.</li>
            <li v-for="trecho in duvidas.trechos" :key="trecho">Pouco nítido: “{{ trecho }}”</li>
        </ul>
        <div v-if="pode" class="mt-3 grid gap-2" :class="temPagina ? 'grid-cols-2' : ''">
            <button v-if="temPagina" type="button" :class="botao" class="bg-bb-fundo" @click="$emit('ver')">
                <FileText class="h-[18px] w-[18px]" aria-hidden="true" /> Ver a página
            </button>
            <button type="button" :class="botao" class="bg-bb-botao text-bb-botao-texto" :disabled="enviando" @click="$emit('conferi')">
                <LoaderCircle v-if="enviando" class="h-[18px] w-[18px] animate-spin" aria-hidden="true" />
                <Check v-else class="h-[18px] w-[18px]" aria-hidden="true" /> Conferi
            </button>
        </div>
    </section>
</template>
