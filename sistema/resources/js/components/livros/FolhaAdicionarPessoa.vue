<script setup lang="ts">
// Folha para o dono pôr no livro alguém que já tem conta, pelo e-mail (passo 45). Desce do
// alto da tela: embaixo, o teclado do celular cobriria o campo.
import InputError from '@/components/InputError.vue';
import { Sheet, SheetContent, SheetTitle } from '@/components/ui/sheet';
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { watch } from 'vue';

const props = defineProps<{ livroId: number }>();

const aberta = defineModel<boolean>('aberta', { required: true });
const form = useForm({ email: '' });

watch(aberta, (abriu) => {
    if (!abriu) return;
    form.clearErrors();
    form.email = ''; // o reset() voltaria ao último e-mail enviado, que o Inertia guarda como padrão
});

const adicionar = () => form.post(route('livros.membros.store', props.livroId), { preserveScroll: true, onSuccess: () => (aberta.value = false) });
</script>

<template>
    <Sheet v-model:open="aberta">
        <SheetContent side="top" class="rounded-b-[22px] border-bb-divisoria bg-bb-fundo px-[18px] pb-6 pt-[max(20px,env(safe-area-inset-top))] text-bb-texto" :aria-describedby="undefined">
            <SheetTitle class="mb-1 text-left font-titulo text-[15px] text-bb-texto">Adicionar pessoa</SheetTitle>
            <p class="mb-3 text-[14px] text-bb-texto-suave">A pessoa precisa já ter conta no Bom Bocado.</p>
            <form class="grid gap-2.5" novalidate @submit.prevent="adicionar">
                <label for="email-da-pessoa" class="sr-only">E-mail da pessoa</label>
                <input
                    id="email-da-pessoa"
                    v-model="form.email"
                    type="email"
                    inputmode="email"
                    autocapitalize="none"
                    autocomplete="off"
                    placeholder="E-mail da pessoa"
                    class="block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja"
                />
                <InputError :message="form.errors.email" />
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Adicionar
                </button>
            </form>
        </SheetContent>
    </Sheet>
</template>
