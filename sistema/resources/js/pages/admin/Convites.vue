<script setup lang="ts">
// Convites do administrador (passo 21): convidar por nome e e-mail, reenviar e cancelar.
// No alto, as indicações pendentes (passo 63a), lista A de docs/prototipos/indicar.png.
import InputError from '@/components/InputError.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ChevronLeft, LoaderCircle } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Convite {
    id: number;
    nome: string;
    email: string;
    situacao: 'pendente' | 'vencido';
    validade: string;
}

interface Indicacao {
    id: number;
    nome: string;
    email: string;
    por: string;
}

defineProps<{
    indicacoes: Indicacao[];
    convites: Convite[];
    status?: string;
}>();

const form = useForm({ nome: '', email: '' });

const erroDeEnvio = computed(() => (usePage().props.errors as Record<string, string>).envio);

// Convite ou indicação com ação em andamento: trava os botões para não mandar o e-mail duas vezes.
const ocupado = ref<string | null>(null);

const convidar = () => {
    form.post(route('admin.convites.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const opcoes = (id: string) => ({
    preserveScroll: true,
    onStart: () => (ocupado.value = id),
    onFinish: () => (ocupado.value = null),
});

const reenviar = (convite: Convite) => {
    router.post(route('admin.convites.reenviar', convite.id), {}, opcoes(`convite-${convite.id}`));
};

const responder = (indicacao: Indicacao, acao: 'convidar' | 'recusar') => {
    router.post(route(`admin.indicacoes.${acao}`, indicacao.id), {}, opcoes(`indicacao-${indicacao.id}`));
};

const cancelar = (convite: Convite) => {
    if (window.confirm(`Cancelar o convite de ${convite.nome}? O link enviado deixa de valer.`)) {
        router.delete(route('admin.convites.destroy', convite.id), opcoes(`convite-${convite.id}`));
    }
};

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
</script>

<template>
    <Head title="Convites" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('admin.painel')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">Convites</h1>
            </header>

            <p v-if="status" role="status" class="mb-4 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>
            <p v-if="erroDeEnvio" role="alert" class="mb-4 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium text-red-600 dark:text-red-400">
                {{ erroDeEnvio }}
            </p>

            <section v-if="indicacoes.length" class="mb-9">
                <h2 class="mb-1 font-titulo text-base">Indicações</h2>
                <ul>
                    <li v-for="indicacao in indicacoes" :key="indicacao.id" class="border-b border-bb-divisoria py-3.5">
                        <b class="block break-words text-base leading-tight">{{ indicacao.nome }}</b>
                        <span class="block break-all text-sm text-bb-texto-suave">{{ indicacao.email }}</span>
                        <span class="block break-words text-sm text-bb-texto-suave">Indicação de {{ indicacao.por }}</span>
                        <div class="mt-2.5 flex gap-2">
                            <button
                                type="button"
                                :disabled="ocupado !== null"
                                :aria-label="`Convidar ${indicacao.nome}`"
                                @click="responder(indicacao, 'convidar')"
                                class="flex h-10 items-center gap-2 rounded-xl bg-bb-botao px-4 text-sm font-bold text-bb-botao-texto disabled:opacity-60"
                            >
                                <LoaderCircle v-if="ocupado === `indicacao-${indicacao.id}`" class="h-4 w-4 animate-spin" />
                                Convidar
                            </button>
                            <button
                                type="button"
                                :disabled="ocupado !== null"
                                :aria-label="`Recusar ${indicacao.nome}`"
                                @click="responder(indicacao, 'recusar')"
                                class="h-10 rounded-xl bg-bb-campo px-4 text-sm font-bold disabled:opacity-60"
                            >
                                Recusar
                            </button>
                        </div>
                    </li>
                </ul>
            </section>

            <section>
                <h2 class="mb-3 font-titulo text-base">Convidar pessoa</h2>
                <form @submit.prevent="convidar" class="flex flex-col gap-4">
                    <div class="grid gap-2">
                        <label for="nome" class="text-sm font-bold">Nome</label>
                        <input id="nome" v-model="form.nome" type="text" required maxlength="255" autocomplete="off" :class="campo" />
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
                            autocomplete="off"
                            inputmode="email"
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
                        Enviar convite
                    </button>
                </form>
            </section>

            <section class="mt-9">
                <h2 class="mb-1 font-titulo text-base">Aguardando</h2>
                <p v-if="!convites.length" class="py-3 text-[15px] text-bb-texto-suave">Nenhum convite pendente ou vencido.</p>
                <ul v-else>
                    <li v-for="convite in convites" :key="convite.id" class="border-b border-bb-divisoria py-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <b class="block text-base leading-tight">{{ convite.nome }}</b>
                                <span class="block truncate text-sm text-bb-texto-suave">{{ convite.email }}</span>
                            </div>
                            <span
                                class="shrink-0 rounded-md px-[7px] py-0.5 text-[11.5px] font-bold"
                                :class="convite.situacao === 'pendente' ? 'bg-bb-laranja text-white' : 'border-[1.5px] border-dashed border-bb-texto'"
                            >
                                {{ convite.situacao === 'pendente' ? 'Pendente' : 'Vencido' }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-bb-texto-suave">
                            {{ convite.situacao === 'pendente' ? 'Vale até' : 'Venceu em' }} {{ convite.validade }}
                        </p>
                        <div class="mt-2.5 flex gap-2">
                            <button
                                type="button"
                                :disabled="ocupado !== null"
                                @click="reenviar(convite)"
                                class="flex h-10 items-center gap-2 rounded-xl bg-bb-botao px-4 text-sm font-bold text-bb-botao-texto disabled:opacity-60"
                            >
                                <LoaderCircle v-if="ocupado === `convite-${convite.id}`" class="h-4 w-4 animate-spin" />
                                Reenviar
                            </button>
                            <button
                                type="button"
                                :disabled="ocupado !== null"
                                @click="cancelar(convite)"
                                class="h-10 rounded-xl bg-bb-campo px-4 text-sm font-bold disabled:opacity-60"
                            >
                                Cancelar
                            </button>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
