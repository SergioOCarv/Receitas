<script setup lang="ts">
// Confirmação antes de apagar um livro (passo 44). Não passa pela lixeira.
import ConfirmacaoDoLivro from '@/components/livros/ConfirmacaoDoLivro.vue';
import { useForm } from '@inertiajs/vue3';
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
    <ConfirmacaoDoLivro
        :livro-id="livro.id"
        :pergunta="`Apagar o livro ${livro.nome}?`"
        :explicacao="oQueAcontece"
        acao="Apagar livro"
        :enviando="form.processing"
        @confirmar="apagar"
    />
</template>
