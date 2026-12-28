<script setup lang="ts">
// "Meus livros" (passo 44, opção C de docs/prototipos/livros.png).
import BolinhaUsuario from '@/components/BolinhaUsuario.vue';
import FolhaNomeDoLivro from '@/components/livros/FolhaNomeDoLivro.vue';
import { contar } from '@/lib/plural';
import { voltarDaConta } from '@/lib/voltarDaConta';
import type { LivroNaLista } from '@/types/livros';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, Plus } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    livros: LivroNaLista[];
    status?: string | null;
}>();

const criando = ref(false);

const resumo = (livro: LivroNaLista) =>
    [
        contar(livro.receitas, 'receita', 'receitas'),
        livro.quantasPessoas === 1 ? 'só você' : `${livro.quantasPessoas} pessoas`,
        livro.donoNome && `de ${livro.donoNome}`,
    ]
        .filter(Boolean)
        .join(' · ');
</script>

<template>
    <Head title="Meus livros" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="voltarDaConta()" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="flex-1 font-titulo text-[22px] tracking-tight">Meus livros</h1>
                <button type="button" class="grid h-11 w-11 flex-none place-items-center rounded-full bg-bb-botao text-bb-botao-texto" aria-label="Novo livro" @click="criando = true">
                    <Plus class="h-6 w-6" />
                </button>
            </header>

            <p v-if="status" role="status" class="mb-3 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

            <ul>
                <li v-for="livro in livros" :key="livro.id">
                    <Link :href="route('livros.show', livro.id)" class="flex min-h-[66px] items-center gap-3 border-b border-bb-divisoria py-2">
                        <span class="flex flex-none" aria-hidden="true">
                            <BolinhaUsuario v-for="pessoa in livro.pessoas" :key="pessoa.id" v-bind="pessoa" class="-ml-2.5 h-9 w-9 border-2 border-bb-fundo text-[14px] first:ml-0" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <b class="block break-words text-[15px]">{{ livro.nome }}</b>
                            <span class="block text-[13px] text-bb-texto-suave">{{ resumo(livro) }}</span>
                        </span>
                    </Link>
                </li>
            </ul>
        </div>

        <FolhaNomeDoLivro v-model:aberta="criando" />
    </div>
</template>
