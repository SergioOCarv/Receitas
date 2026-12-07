<script setup lang="ts">
// Mudar a senha (passo 26): senha atual, nova e confirmação. Sai de todos os outros aparelhos.
import InputError from '@/components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, LoaderCircle } from 'lucide-vue-next';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const salvar = () => {
    form.put(route('conta.senha.atualizar'), {
        onFinish: () => form.reset('current_password', 'password', 'password_confirmation'),
    });
};

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
</script>

<template>
    <Head title="Mudar a senha" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('conta')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">Mudar a senha</h1>
            </header>

            <p class="mb-5 mt-2 text-[15px] text-bb-texto-suave">Ao mudar a senha, você sai dos seus outros aparelhos. Neste, você continua.</p>

            <form @submit.prevent="salvar" class="flex flex-col gap-5">
                <div class="grid gap-2">
                    <label for="current_password" class="text-sm font-bold">Senha atual</label>
                    <input
                        id="current_password"
                        v-model="form.current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        :class="campo"
                    />
                    <InputError :message="form.errors.current_password" />
                </div>

                <div class="grid gap-2">
                    <label for="password" class="text-sm font-bold">Nova senha</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Pelo menos 8 caracteres"
                        :class="campo"
                    />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="grid gap-2">
                    <label for="password_confirmation" class="text-sm font-bold">Repita a nova senha</label>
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
                    Mudar a senha
                </button>
            </form>
        </div>
    </div>
</template>
