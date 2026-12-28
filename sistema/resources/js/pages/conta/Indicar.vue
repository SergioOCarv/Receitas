<script setup lang="ts">
// Indicar alguém (passo 63a), opção 1 de docs/prototipos/indicar.png.
import InputError from '@/components/InputError.vue';
import { voltarDaConta } from '@/lib/voltarDaConta';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, LoaderCircle } from 'lucide-vue-next';

const form = useForm({ nome: '', email: '' });

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
</script>

<template>
    <Head title="Indicar alguém" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="voltarDaConta()" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">Indicar alguém</h1>
            </header>

            <p class="mb-5 mt-2 text-[15px] text-bb-texto-suave">
                O administrador analisa a indicação. Se aprovar, a pessoa recebe um convite por <span class="whitespace-nowrap">e-mail</span>.
            </p>

            <form novalidate @submit.prevent="form.post(route('conta.indicar.enviar'))" class="flex flex-col gap-5">
                <div class="grid gap-2">
                    <label for="nome" class="text-sm font-bold">Nome</label>
                    <input id="nome" v-model="form.nome" type="text" required maxlength="80" autocomplete="off" :class="campo" />
                    <InputError :message="form.errors.nome" />
                </div>

                <div class="grid gap-2">
                    <label for="email" class="text-sm font-bold">E-mail</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        maxlength="255"
                        inputmode="email"
                        autocapitalize="none"
                        autocomplete="off"
                        :class="campo"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Enviar indicação
                </button>
            </form>
        </div>
    </div>
</template>
