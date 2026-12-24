<script setup lang="ts">
// Folha com o nome do livro: serve para criar e para renomear (passo 44). Desce do alto da
// tela: embaixo, o teclado do celular cobria o campo.
import InputError from '@/components/InputError.vue';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { watch } from 'vue';

const props = defineProps<{
    /** Sem ele, cria um livro novo. */
    livro?: { id: number; nome: string };
}>();

const aberta = defineModel<boolean>('aberta', { required: true });
const form = useForm({ nome: '' });

// Cada vez que abre, começa do nome atual e sem o erro da vez anterior.
watch(aberta, (abriu) => {
    if (!abriu) return;
    form.clearErrors();
    form.nome = props.livro?.nome ?? '';
});

const salvar = () => {
    const opcoes = { preserveScroll: true, onSuccess: () => (aberta.value = false) };
    if (props.livro) form.patch(route('livros.update', props.livro.id), opcoes);
    else form.post(route('livros.store'), opcoes);
};
</script>

<template>
    <Sheet v-model:open="aberta">
        <SheetContent side="top" class="rounded-b-[22px] border-bb-divisoria bg-bb-fundo px-[18px] pb-6 pt-[max(20px,env(safe-area-inset-top))] text-bb-texto" :aria-describedby="undefined">
            <SheetTitle class="mb-3 text-left font-titulo text-[15px] text-bb-texto">{{ livro ? 'Renomear livro' : 'Novo livro' }}</SheetTitle>
            <form class="grid gap-2.5" @submit.prevent="salvar">
                <label for="nome-do-livro" class="sr-only">Nome do livro</label>
                <input
                    id="nome-do-livro"
                    v-model="form.nome"
                    type="text"
                    required
                    maxlength="60"
                    autocomplete="off"
                    placeholder="Nome do livro"
                    class="block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja"
                />
                <InputError :message="form.errors.nome" />
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    {{ livro ? 'Salvar' : 'Criar livro' }}
                </button>
            </form>
        </SheetContent>
    </Sheet>
</template>
