<script setup lang="ts">
// Cota diária e teto mensal da leitura com IA (passo 62) e o saldo real da API (62a).
import InputError from '@/components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{ cota: number; manuscritas: number; teto: string }>();

const form = useForm({ cota_diaria: String(props.cota), cota_manuscritas: String(props.manuscritas), teto_mensal: props.teto });
const salvar = () => form.put(route('admin.limites.salvar'));

const formSaldo = useForm({ saldo: '' });
const salvarSaldo = () => formSaldo.post(route('admin.saldo'));

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
</script>

<template>
    <Head title="Limites e saldo" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('admin.painel')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">Limites e saldo</h1>
            </header>

            <h2 class="mb-1.5 font-titulo text-base">Limites</h2>
            <p class="mb-5 text-[15px] leading-snug text-bb-texto-suave">
                Quem passa do limite recebe a receita como rascunho e pode ler de novo depois. Zero no primeiro ou no último desliga a leitura automática; no do meio, só a de letra cursiva.
            </p>

            <form class="flex flex-col gap-5" @submit.prevent="salvar">
                <div class="grid gap-2">
                    <label for="cota" class="text-sm font-bold">Leituras por pessoa por dia</label>
                    <input id="cota" v-model="form.cota_diaria" type="text" inputmode="numeric" maxlength="3" required autocomplete="off" :class="campo" />
                    <InputError :message="form.errors.cota_diaria" />
                </div>
                <div class="grid gap-2">
                    <label for="manuscritas" class="text-sm font-bold">Letra cursiva por pessoa por mês</label>
                    <input id="manuscritas" v-model="form.cota_manuscritas" type="text" inputmode="numeric" maxlength="3" required autocomplete="off" :class="campo" />
                    <p class="text-[13.5px] text-bb-texto-suave">Cada uma custa cerca de US$ 0,02, umas 20 vezes as outras.</p>
                    <InputError :message="form.errors.cota_manuscritas" />
                </div>
                <div class="grid gap-2">
                    <label for="teto" class="text-sm font-bold">Teto do mês para todos, em dólares</label>
                    <input id="teto" v-model="form.teto_mensal" type="text" inputmode="decimal" maxlength="6" required autocomplete="off" :class="campo" />
                    <p class="text-[13.5px] text-bb-texto-suave">Cada leitura comum custa cerca de US$ 0,001: com US$ 2,00, são umas 2.000 por mês.</p>
                    <InputError :message="form.errors.teto_mensal" />
                </div>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Salvar limites
                </button>
            </form>

            <h2 class="mb-1.5 mt-10 font-titulo text-base">Saldo da API</h2>
            <p class="mb-5 text-[15px] leading-snug text-bb-texto-suave">
                Copie o valor da
                <a href="https://platform.claude.com/spending/billing" target="_blank" rel="noopener noreferrer" class="font-bold text-bb-texto underline underline-offset-4">página de cobrança</a>.
                O app desconta dele o que gastar a partir de agora. Informe de novo depois de cada recarga.
            </p>
            <form class="flex flex-col gap-5" @submit.prevent="salvarSaldo">
                <div class="grid gap-2">
                    <label for="saldo" class="text-sm font-bold">Saldo real, em dólares</label>
                    <input id="saldo" v-model="formSaldo.saldo" type="text" inputmode="decimal" maxlength="7" required autocomplete="off" placeholder="4,80" :class="campo" />
                    <InputError :message="formSaldo.errors.saldo" />
                </div>
                <button
                    type="submit"
                    :disabled="formSaldo.processing"
                    class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto disabled:opacity-60"
                >
                    <LoaderCircle v-if="formSaldo.processing" class="h-4 w-4 animate-spin" />
                    Salvar saldo
                </button>
            </form>
        </div>
    </div>
</template>
