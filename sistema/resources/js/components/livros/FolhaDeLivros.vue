<script setup lang="ts">
// Folha de baixo para escolher um livro: seletor da lista (passo 41), "Mover para outro livro",
// livro padrão e livro da receita nova (passo 47). O slot põe algo depois da lista.
import { Sheet, SheetContent, SheetDescription, SheetTitle } from '@/components/ui/sheet';
import { Check } from 'lucide-vue-next';

defineProps<{
    titulo: string;
    explicacao?: string;
    /** `id` nulo é a opção "Todos os livros", do seletor da lista. */
    livros: { id: number | null; nome: string }[];
    /** Sem ele, nenhum aparece marcado. */
    escolhido?: number | null;
    enviando?: boolean;
    erro?: string;
}>();

defineEmits<{ escolher: [livro: number | null] }>();

const aberta = defineModel<boolean>('aberta', { required: true });
</script>

<template>
    <Sheet v-model:open="aberta">
        <SheetContent
            side="bottom"
            class="max-h-[80dvh] overflow-y-auto rounded-t-[22px] border-bb-divisoria bg-bb-fundo px-[18px] pb-6 pt-5 text-bb-texto"
            v-bind="explicacao ? {} : { 'aria-describedby': undefined }"
        >
            <SheetTitle class="mb-1.5 pr-8 text-left font-titulo text-[15px] text-bb-texto">{{ titulo }}</SheetTitle>
            <SheetDescription v-if="explicacao" class="mb-1.5 text-left text-[15px] leading-snug text-bb-texto-suave">{{ explicacao }}</SheetDescription>
            <p v-if="erro" role="alert" class="mb-1.5 text-sm text-red-600 dark:text-red-400">{{ erro }}</p>
            <button
                v-for="livro in livros"
                :key="livro.id ?? 'todos'"
                type="button"
                class="flex min-h-12 w-full items-center justify-between gap-3 border-b border-bb-divisoria py-2 text-left text-base disabled:opacity-60"
                :class="livro.id === escolhido ? 'font-bold' : ''"
                :aria-pressed="escolhido === undefined ? undefined : livro.id === escolhido"
                :disabled="enviando"
                @click="$emit('escolher', livro.id)"
            >
                <span class="min-w-0 break-words">{{ livro.nome }}</span>
                <Check v-if="livro.id === escolhido" class="h-5 w-5 flex-none text-bb-laranja" aria-hidden="true" />
            </button>
            <slot />
        </SheetContent>
    </Sheet>
</template>
