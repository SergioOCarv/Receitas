<script setup lang="ts">
// Seletor de livro (passo 41): uma linha própria acima dos chips, que abre uma folha de baixo
// (docs/prototipos/seletor-de-livro.png, opção A).
import { Sheet, SheetContent, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import type { LivroDaLista } from '@/types/receitas';
import { Link } from '@inertiajs/vue3';
import { Check, ChevronDown, Settings2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    livros: LivroDaLista[];
    /** Nulo é "Todos os livros". */
    escolhido: number | null;
}>();

const emit = defineEmits<{ escolher: [livro: number | null] }>();

const aberta = ref(false);
const opcoes = computed(() => [{ id: null, nome: 'Todos os livros' }, ...props.livros]);
const atual = computed(() => opcoes.value.find((livro) => livro.id === props.escolhido) ?? opcoes.value[0]);

function escolher(livro: number | null) {
    aberta.value = false;
    if (livro !== props.escolhido) emit('escolher', livro);
}
</script>

<template>
    <Sheet v-model:open="aberta">
        <SheetTrigger class="-mb-1 flex h-11 max-w-full items-center gap-1.5 px-[18px] pt-1.5 text-[15px] font-bold" :aria-label="`Livro: ${atual.nome}. Trocar`">
            <span class="truncate">{{ atual.nome }}</span>
            <ChevronDown class="h-4 w-4 flex-none text-bb-laranja" aria-hidden="true" />
        </SheetTrigger>

        <SheetContent side="bottom" class="max-h-[80dvh] overflow-y-auto rounded-t-[22px] border-bb-divisoria bg-bb-fundo px-[18px] pb-6 pt-5 text-bb-texto" :aria-describedby="undefined">
            <SheetTitle class="mb-1.5 text-left font-titulo text-[15px] text-bb-texto">Mostrar receitas de</SheetTitle>
            <button
                v-for="livro in opcoes"
                :key="livro.id ?? 'todos'"
                type="button"
                class="flex min-h-12 w-full items-center justify-between gap-3 border-b border-bb-divisoria py-2 text-left text-base"
                :class="livro.id === escolhido ? 'font-bold' : ''"
                :aria-pressed="livro.id === escolhido"
                @click="escolher(livro.id)"
            >
                <span class="min-w-0 break-words">{{ livro.nome }}</span>
                <Check v-if="livro.id === escolhido" class="h-5 w-5 flex-none text-bb-laranja" aria-hidden="true" />
            </button>
            <Link :href="route('livros.index')" class="flex min-h-12 items-center gap-2 pt-1 text-[15px] font-bold text-bb-texto-suave">
                <Settings2 class="h-4 w-4" aria-hidden="true" /> Gerenciar livros
            </Link>
        </SheetContent>
    </Sheet>
</template>
