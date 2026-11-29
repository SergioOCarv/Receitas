<script setup lang="ts">
// Tela aberta pelo link do e-mail (passo 23): grava a senha nova.
import InputError from '@/components/InputError.vue';
import LayoutConta from '@/layouts/LayoutConta.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    token: string;
    email: string;
}>();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const salvar = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
</script>

<template>
    <LayoutConta titulo="Nova senha" descricao="Escolha a senha que você vai usar para entrar.">
        <Head title="Nova senha" />

        <form @submit.prevent="salvar" class="flex flex-col gap-5">
            <div class="grid gap-2">
                <label for="email" class="text-sm font-bold">E-mail</label>
                <input id="email" v-model="form.email" type="email" readonly autocomplete="username" :class="[campo, 'text-bb-texto-suave']" />
                <InputError :message="form.errors.email" />
            </div>

            <div class="grid gap-2">
                <label for="password" class="text-sm font-bold">Nova senha</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    autofocus
                    minlength="8"
                    autocomplete="new-password"
                    placeholder="Pelo menos 8 caracteres"
                    :class="campo"
                />
                <InputError :message="form.errors.password" />
            </div>

            <div class="grid gap-2">
                <label for="password_confirmation" class="text-sm font-bold">Repita a senha</label>
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    :class="campo"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="mt-2 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
            >
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Criar nova senha
            </button>

            <Link
                :href="route('password.request')"
                class="mx-auto py-2 text-[15px] font-medium text-bb-texto-suave underline underline-offset-4"
            >
                Pedir outro link
            </Link>
        </form>
    </LayoutConta>
</template>
