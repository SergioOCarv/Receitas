<script setup lang="ts">
// Seletor de livro (passo 41): uma linha própria acima dos chips, que abre uma folha de baixo
// (docs/prototipos/seletor-de-livro.png, opção A).
import FolhaDeLivros from '@/components/livros/FolhaDeLivros.vue';
import type { LivroDaLista } from '@/types/receitas';
import { Link } from '@inertiajs/vue3';
import { ChevronDown, Settings2 } from 'lucide-vue-next';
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
    <button
        type="button"
        class="-mb-1 flex h-11 max-w-full items-center gap-1.5 px-[18px] pt-1.5 text-[15px] font-bold"
        :aria-label="`Livro: ${atual.nome}. Trocar`"
        aria-haspopup="dialog"
        :aria-expanded="aberta"
        @click="aberta = true"
    >
        <span class="truncate">{{ atual.nome }}</span>
        <ChevronDown class="h-4 w-4 flex-none text-bb-laranja" aria-hidden="true" />
    </button>

    <FolhaDeLivros v-model:aberta="aberta" titulo="Mostrar receitas de" :livros="opcoes" :escolhido="escolhido" @escolher="escolher">
        <Link :href="route('livros.index')" class="flex min-h-12 items-center gap-2 pt-1 text-[15px] font-bold text-bb-texto-suave">
            <Settings2 class="h-4 w-4" aria-hidden="true" /> Gerenciar livros
        </Link>
    </FolhaDeLivros>
</template>
