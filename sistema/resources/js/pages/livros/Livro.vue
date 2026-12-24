<script setup lang="ts">
// A tela de um livro (opção C de docs/prototipos/livros.png): renomear e apagar nos três
// pontos (passo 44) e quem está no livro (passo 45). O dono adiciona e remove; o membro sai.
import BolinhaUsuario from '@/components/BolinhaUsuario.vue';
import FolhaAdicionarPessoa from '@/components/livros/FolhaAdicionarPessoa.vue';
import FolhaNomeDoLivro from '@/components/livros/FolhaNomeDoLivro.vue';
import FolhaRemoverPessoa from '@/components/livros/FolhaRemoverPessoa.vue';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { contar } from '@/lib/plural';
import type { ParticipanteDoLivro } from '@/types/livros';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, EllipsisVertical, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{
    livro: { id: number; nome: string; pessoal: boolean; receitas: number };
    pessoas: ParticipanteDoLivro[];
    pode: { renomear: boolean; apagar: boolean; gerenciarMembros: boolean; sair: boolean };
    status?: string | null;
}>();

const renomeando = ref(false);
const adicionando = ref(false);
const removendo = ref<ParticipanteDoLivro | null>(null);

/** "dono · ana@exemplo.com" para o dono; "dono" ou "membro" para os outros. */
const papel = (pessoa: ParticipanteDoLivro) => [pessoa.dono ? 'dono' : !pessoa.email && 'membro', pessoa.email].filter(Boolean).join(' · ');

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
                {{ contar(livro.receitas, 'receita', 'receitas') }} · {{ livro.pessoal ? 'só você' : contar(pessoas.length, 'pessoa', 'pessoas') }}
            </p>

            <template v-if="!livro.pessoal">
                <ul class="mt-2" aria-label="Quem está no livro">
                    <li v-for="pessoa in pessoas" :key="pessoa.id" class="flex min-h-[66px] items-center gap-3 border-b border-bb-divisoria py-2">
                        <BolinhaUsuario :id="pessoa.id" :nome="pessoa.nome" :foto="pessoa.foto" class="h-9 w-9 text-[14px]" />
                        <span class="min-w-0 flex-1">
                            <b class="block break-words text-[15px]">{{ pessoa.nome }}</b>
                            <span class="block break-all text-[13px] text-bb-texto-suave">{{ papel(pessoa) }}</span>
                        </span>
                        <button
                            v-if="pode.gerenciarMembros && !pessoa.dono"
                            type="button"
                            class="-mr-2 h-11 flex-none px-2 text-[13px] font-bold text-bb-texto-suave underline underline-offset-4"
                            :aria-label="`Remover ${pessoa.nome}`"
                            @click="removendo = pessoa"
                        >
                            Remover
                        </button>
                    </li>
                </ul>

                <button
                    v-if="pode.gerenciarMembros"
                    type="button"
                    class="mt-5 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-[15px] font-bold text-bb-botao-texto"
                    @click="adicionando = true"
                >
                    <Plus class="h-5 w-5" /> Adicionar pessoa
                </button>
                <Link v-if="pode.sair" :href="route('livros.confirmar-sair', livro.id)" class="mt-5 flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-[15px] font-bold">
                    Sair do livro
                </Link>
            </template>
        </div>

        <FolhaNomeDoLivro v-model:aberta="renomeando" :livro="livro" />
        <template v-if="pode.gerenciarMembros">
            <FolhaAdicionarPessoa v-model:aberta="adicionando" :livro-id="livro.id" />
            <FolhaRemoverPessoa v-model:pessoa="removendo" :livro-id="livro.id" />
        </template>
    </div>
</template>
