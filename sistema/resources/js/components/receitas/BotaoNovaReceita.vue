<script setup lang="ts">
// Botão "+" redondo no canto de baixo: abre "Escrever" (passo 32) e "Fotografar receita" (passo 56a)
// em botões soltos sobre a lista (opção 3 de docs/prototipos/fotografar-receita.png).
import { barrado, semInternet } from '@/lib/semInternet';
import { Link } from '@inertiajs/vue3';
import { Camera, Pencil, Plus, X } from 'lucide-vue-next';
import { DialogClose, DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DialogTrigger } from 'radix-vue';
import { ref } from 'vue';

// O livro escolhido no seletor da lista já vem marcado na tela seguinte (P54).
const props = defineProps<{ livro: number | null }>();

const livro = () => (props.livro ? { livro: props.livro } : {});

const aberto = ref(false);
const mudar = (abrir: boolean) => (aberto.value = abrir && !barrado());

const canto =
    'pointer-events-none fixed inset-x-0 bottom-0 mx-auto flex w-full max-w-[520px] flex-col items-end gap-3 px-[18px] pb-[max(22px,env(safe-area-inset-bottom))]';
const redondo = 'pointer-events-auto grid h-[58px] w-[58px] place-items-center rounded-full bg-bb-botao text-bb-botao-texto shadow-lg';
const opcao = 'pointer-events-auto flex h-[58px] items-center gap-3 rounded-full bg-bb-fundo pl-5 dark:bg-bb-campo pr-2 text-base font-bold text-bb-texto shadow-lg';
const icone = 'grid h-[42px] w-[42px] place-items-center rounded-full text-white';
</script>

<template>
    <DialogRoot :open="aberto" @update:open="mudar">
        <div :class="canto">
            <DialogTrigger :class="[redondo, semInternet && 'opacity-40']" :aria-disabled="semInternet" aria-label="Nova receita">
                <Plus class="h-7 w-7" :stroke-width="2.5" />
            </DialogTrigger>
        </div>
        <DialogPortal>
            <DialogOverlay
                class="fixed inset-0 z-50 bg-black/60 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0"
            />
            <DialogContent
                class="z-50 outline-none data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=open]:slide-in-from-bottom-4"
                :class="canto"
                :aria-describedby="undefined"
            >
                <DialogTitle class="sr-only">Nova receita</DialogTitle>
                <Link :href="route('receitas.create', livro())" :class="opcao">
                    Escrever
                    <span :class="icone" class="bg-bb-laranja"><Pencil class="h-5 w-5" aria-hidden="true" /></span>
                </Link>
                <Link :href="route('importacoes.fotografar', livro())" :class="opcao">
                    Fotografar receita
                    <span :class="icone" class="bg-bb-azul"><Camera class="h-5 w-5" aria-hidden="true" /></span>
                </Link>
                <DialogClose :class="redondo" aria-label="Fechar">
                    <X class="h-7 w-7" :stroke-width="2.5" />
                </DialogClose>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
