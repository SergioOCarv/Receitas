<script setup lang="ts">
// Confirmação antes de apagar um livro (passo 44). Não passa pela lixeira.
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    livro: { id: number; nome: string };
    /** Receitas que voltam para o livro pessoal de quem as criou. */
    comAutor: number;
    /** Receitas de autor removido, que vão para o livro pessoal do dono (P53). */
    semAutor: number;
}>();

const form = useForm({});
const apagar = () => form.delete(route('livros.destroy', props.livro.id));

const oQueAcontece = computed(() => {
    if (!props.comAutor && !props.semAutor) return 'O livro está vazio.';

    const frases = [];
    if (props.comAutor === 1) frases.push('1 receita volta para o livro pessoal de quem a criou.');
    if (props.comAutor > 1) frases.push(`${props.comAutor} receitas voltam para o livro pessoal de quem as criou.`);
    if (props.semAutor === 1) frases.push('1 receita de autor removido vai para o seu livro pessoal.');
    if (props.semAutor > 1) frases.push(`${props.semAutor} receitas de autor removido vão para o seu livro pessoal.`);

    return [...frases, 'Nenhuma é apagada.'].join(' ');
});
</script>

<template>
    <Head title="Apagar livro" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <main class="mx-auto flex min-h-svh w-full max-w-[520px] flex-col px-[18px] pb-[max(14px,env(safe-area-inset-bottom))] text-center">
            <div class="flex flex-1 flex-col items-center justify-center py-8">
                <h1 class="max-w-full break-words font-titulo text-[22px] tracking-tight">Apagar o livro {{ livro.nome }}?</h1>
                <p class="mt-3 max-w-[300px] text-[15px] leading-snug text-bb-texto-suave">{{ oQueAcontece }}</p>
            </div>

            <div class="grid gap-3">
                <button
                    type="button"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 text-base font-bold text-white disabled:opacity-60"
                    :disabled="form.processing"
                    @click="apagar"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Apagar livro
                </button>
                <Link :href="route('livros.show', livro.id)" class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-base font-bold">
                    Cancelar
                </Link>
            </div>
        </main>
    </div>
</template>
