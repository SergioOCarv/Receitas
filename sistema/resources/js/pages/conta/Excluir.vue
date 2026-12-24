<script setup lang="ts">
// Excluir a própria conta (passo 48a, design 5.14): o que acontece, a senha e o botão vermelho.
import InputError from '@/components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, LoaderCircle } from 'lucide-vue-next';

defineProps<{
    /** O único administrador não pode excluir a conta: o app ficaria sem ninguém para cuidar dele. */
    unicoAdmin: boolean;
}>();

const form = useForm({ current_password: '' });
const excluir = () => form.delete(route('conta.excluir'), { onFinish: () => form.reset() });

const oQueAcontece = [
    'O seu livro pessoal é apagado, com todas as receitas e fotos dele.',
    'As receitas que você criou nos livros de outras pessoas continuam lá, sem o seu nome ("autor removido"). O dono do livro passa a cuidar delas.',
    'Cada livro compartilhado seu passa para o membro mais antigo. Se não houver outra pessoa nele, o livro é apagado com as receitas.',
    'A sua foto, as suas favoritas e as suas receitas da lixeira são apagadas.',
];
</script>

<template>
    <Head title="Excluir minha conta" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('conta')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[20px] tracking-tight">Excluir minha conta</h1>
            </header>

            <p v-if="unicoAdmin" class="mt-2 rounded-xl bg-bb-campo px-4 py-3 text-[15px] leading-snug">
                Você é o único administrador do Bom Bocado, por isso não pode excluir a sua conta. Antes, é preciso haver outro administrador.
            </p>

            <template v-else>
                <p class="mt-2 text-[15px] font-bold">A exclusão é na hora e não tem volta.</p>
                <ul class="mb-6 mt-3 list-disc space-y-2 pl-5 text-[15px] leading-snug text-bb-texto-suave">
                    <li v-for="frase in oQueAcontece" :key="frase">{{ frase }}</li>
                </ul>

                <form class="flex flex-col gap-5" @submit.prevent="excluir">
                    <div class="grid gap-2">
                        <label for="current_password" class="text-sm font-bold">Digite a sua senha para confirmar</label>
                        <input
                            id="current_password"
                            v-model="form.current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja"
                        />
                        <InputError :message="form.errors.current_password" />
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 text-base font-bold text-white disabled:opacity-60"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Excluir minha conta para sempre
                    </button>
                </form>
            </template>
        </div>
    </div>
</template>
