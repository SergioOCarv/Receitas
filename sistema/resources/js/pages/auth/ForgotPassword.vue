<script setup lang="ts">
// "Esqueci a senha" (passo 23): pede o link por e-mail.
import InputError from '@/components/InputError.vue';
import LayoutConta from '@/layouts/LayoutConta.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

const pedir = () => {
    form.post(route('password.email'));
};

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
</script>

<template>
    <LayoutConta titulo="Esqueci a senha" descricao="Informe o seu e-mail para receber o link de uma senha nova.">
        <Head title="Esqueci a senha" />

        <p v-if="status" role="status" class="mb-5 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">
            {{ status }}
        </p>

        <form @submit.prevent="pedir" class="flex flex-col gap-5">
            <div class="grid gap-2">
                <label for="email" class="text-sm font-bold">E-mail</label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autofocus
                    autocomplete="email"
                    inputmode="email"
                    placeholder="seu@email.com"
                    :class="campo"
                />
                <InputError :message="form.errors.email" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="mt-2 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
            >
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Enviar o link
            </button>

            <Link :href="route('login')" class="mx-auto py-2 text-[15px] font-medium text-bb-texto-suave underline underline-offset-4">
                Voltar para a entrada
            </Link>
        </form>
    </LayoutConta>
</template>
