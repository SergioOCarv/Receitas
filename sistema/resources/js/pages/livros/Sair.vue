<script setup lang="ts">
// Confirmação antes de sair de um livro de outra pessoa (passo 45, P51).
import ConfirmacaoDoLivro from '@/components/livros/ConfirmacaoDoLivro.vue';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    livro: { id: number; nome: string };
    /** Receitas que a pessoa criou e que vão com ela. */
    minhas: number;
}>();

const form = useForm({});
const sair = () => form.post(route('livros.sair', props.livro.id));

const oQueAcontece = computed(() => {
    const perde = 'Você deixa de ver as receitas das outras pessoas.';
    if (!props.minhas) return perde;

    return props.minhas === 1 ? `A receita que você criou volta para o seu livro pessoal. ${perde}` : `As ${props.minhas} receitas que você criou voltam para o seu livro pessoal. ${perde}`;
});
</script>

<template>
    <ConfirmacaoDoLivro
        :livro-id="livro.id"
        :pergunta="`Sair do livro ${livro.nome}?`"
        :explicacao="oQueAcontece"
        acao="Sair do livro"
        :enviando="form.processing"
        @confirmar="sair"
    />
</template>
