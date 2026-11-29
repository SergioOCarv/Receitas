<script setup lang="ts">
// Link do e-mail de convite (passo 22): nome (editável), e-mail (só leitura) e a senha nova.
import InputError from '@/components/InputError.vue';
import LayoutConta from '@/layouts/LayoutConta.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    // null: o link não vale mais (usado, vencido, cancelado ou inventado).
    convite: { nome: string; email: string; token: string } | null;
}>();

const form = useForm({
    name: props.convite?.nome ?? '',
    password: '',
    password_confirmation: '',
});

const criar = () => {
    if (!props.convite) return;

    form.post(route('convite.aceitar', props.convite.token), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja disabled:text-bb-texto-suave';
</script>

<template>
    <LayoutConta v-if="convite" titulo="Criar sua conta" descricao="Escolha uma senha para entrar no app.">
        <Head title="Criar sua conta" />

        <form @submit.prevent="criar" class="flex flex-col gap-5">
            <div class="grid gap-2">
                <label for="name" class="text-sm font-bold">Nome</label>
                <input id="name" v-model="form.name" type="text" required maxlength="255" autocomplete="name" :class="campo" />
                <InputError :message="form.errors.name" />
            </div>

            <div class="grid gap-2">
                <label for="email" class="text-sm font-bold">E-mail</label>
                <!-- Só para ver (e para o gerenciador de senhas): o e-mail vem do convite. -->
                <input id="email" :value="convite.email" type="email" readonly autocomplete="username" :class="[campo, 'text-bb-texto-suave']" />
            </div>

            <div class="grid gap-2">
                <label for="password" class="text-sm font-bold">Senha</label>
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
                Criar minha conta
            </button>
        </form>
    </LayoutConta>

    <LayoutConta v-else titulo="Convite" descricao="Este convite não vale mais. Peça um novo ao administrador.">
        <Head title="Convite" />

        <Link :href="route('login')" class="mx-auto block w-fit py-2 text-[15px] font-medium text-bb-texto-suave underline underline-offset-4">
            Ir para a tela de entrada
        </Link>
    </LayoutConta>
</template>
