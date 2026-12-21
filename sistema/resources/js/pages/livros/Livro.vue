<script setup lang="ts">
// A tela de um livro (passo 44, opção C): renomear e apagar nos três pontos. Quem está no
// livro aparece a partir do passo 45.
import FolhaNomeDoLivro from '@/components/livros/FolhaNomeDoLivro.vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { contar } from '@/lib/plural';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, EllipsisVertical, Pencil, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    livro: { id: number; nome: string; pessoal: boolean; receitas: number };
    pode: { renomear: boolean; apagar: boolean };
    status?: string | null;
}>();

const renomeando = ref(false);
const itemDoMenu = 'h-11 cursor-pointer gap-3 rounded-lg px-3 text-[15px] font-medium focus:bg-bb-campo';
</script>

<template>
    <Head :title="livro.nome" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('livros.index')" class="-ml-2 grid h-11 w-11 flex-none place-items-center rounded-full" aria-label="Voltar para Meus livros">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="min-w-0 flex-1 break-words font-titulo text-[22px] tracking-tight">{{ livro.nome }}</h1>
                <!-- modal falso: assim o menu não prende o toque quando abre a folha. -->
                <DropdownMenu v-if="pode.renomear || pode.apagar" :modal="false">
                    <DropdownMenuTrigger class="-mr-2 grid h-11 w-11 flex-none place-items-center rounded-full" aria-label="Mais opções">
                        <EllipsisVertical class="h-5 w-5" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="min-w-48 rounded-xl border-bb-divisoria bg-bb-fundo text-bb-texto">
                        <DropdownMenuItem v-if="pode.renomear" :class="[itemDoMenu, 'focus:text-bb-texto']" @select="renomeando = true">
                            <Pencil /> Renomear livro
                        </DropdownMenuItem>
                        <DropdownMenuItem v-if="pode.apagar" as-child :class="[itemDoMenu, 'text-red-600 focus:text-red-600 dark:text-red-400 dark:focus:text-red-400']">
                            <Link :href="route('livros.confirmar-apagar', livro.id)"><Trash2 /> Apagar livro</Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </header>

            <p v-if="status" role="status" class="mb-3 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

            <p class="text-[13px] text-bb-texto-suave">
                {{ contar(livro.receitas, 'receita', 'receitas') }} · {{ livro.pessoal ? 'só você' : 'livro compartilhado' }}
            </p>
        </div>

        <FolhaNomeDoLivro v-model:aberta="renomeando" :livro="livro" />
    </div>
</template>
