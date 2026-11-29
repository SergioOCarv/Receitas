<script setup lang="ts">
// Tela de login (passo 18). Sem a caixinha "lembrar de mim": o app sempre lembra (P44).
import InputError from '@/components/InputError.vue';
import LayoutConta from '@/layouts/LayoutConta.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
});

const entrar = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
</script>

<template>
    <LayoutConta titulo="Entrar">
        <Head title="Entrar" />

        <!-- Avisos vindos de outra tela (ex.: conta bloqueada, senha trocada) -->
        <p v-if="status" role="status" class="mb-5 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">
            {{ status }}
        </p>

        <form @submit.prevent="entrar" class="flex flex-col gap-5">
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

            <div class="grid gap-2">
                <label for="password" class="text-sm font-bold">Senha</label>
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="Sua senha"
                    :class="campo"
                />
                <InputError :message="form.errors.password" />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="mt-2 flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
            >
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                Entrar
            </button>

            <Link
                v-if="canResetPassword"
                :href="route('password.request')"
                class="mx-auto py-2 text-[15px] font-medium text-bb-texto-suave underline underline-offset-4"
            >
                Esqueci a senha
            </Link>
        </form>
    </LayoutConta>
</template>
