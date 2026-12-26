<script setup lang="ts">
// Administração (passo 62), opção 1 de docs/prototipos/administracao.png: o resumo do mês e o menu.
import { dolar } from '@/lib/dolar';
import { contar } from '@/lib/plural';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Mail, SlidersHorizontal, UsersRound } from 'lucide-vue-next';
import { computed } from 'vue';

/** Valores em milionésimos de dólar. */
const props = defineProps<{
    mes: string;
    gasto: number;
    leituras: number;
    cota: number;
    teto: number;
    pessoas: number;
    convites: number;
    status?: string;
}>();

const desligada = computed(() => props.cota === 0 || props.teto === 0);
const porcento = computed(() => (props.teto ? Math.floor((props.gasto / props.teto) * 100) : 0));
const item = 'flex min-h-14 w-full items-center gap-3 border-b border-bb-divisoria text-left text-base font-bold';
</script>

<template>
    <Head title="Administração" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('conta')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">Administração</h1>
            </header>

            <p v-if="status" role="status" class="mb-4 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

            <section class="rounded-2xl bg-bb-campo p-4" aria-labelledby="gasto-do-mes">
                <h2 id="gasto-do-mes" class="text-[13.5px] text-bb-texto-suave">Gasto estimado em {{ mes }}</h2>
                <p class="mt-0.5 font-titulo text-[22px]">{{ dolar(gasto) }}</p>
                <template v-if="!desligada">
                    <div class="mb-2 mt-2.5 h-[9px] overflow-hidden rounded-full bg-[color-mix(in_srgb,var(--bb-texto)_14%,transparent)]" aria-hidden="true">
                        <div class="h-full rounded-full" :class="porcento >= 100 ? 'bg-red-600' : 'bg-bb-laranja'" :style="{ width: `${Math.min(porcento, 100)}%` }" />
                    </div>
                    <p class="text-[13.5px] text-bb-texto-suave">{{ porcento }}% do teto de {{ dolar(teto) }} · {{ contar(leituras, 'leitura', 'leituras') }}</p>
                    <p v-if="porcento >= 100" class="mt-1.5 text-[14px] font-bold">O teto acabou: ninguém lê receitas até o dia 1º.</p>
                </template>
                <p v-else class="mt-1.5 text-[14px] font-bold">A leitura automática está desligada nos limites.</p>
            </section>

            <nav class="mt-3">
                <Link :href="route('admin.pessoas')" :class="item">
                    <UsersRound class="h-5 w-5 flex-none" />
                    <span class="flex-1">Pessoas</span>
                    <span class="text-[15px] font-medium text-bb-texto-suave">{{ pessoas }}</span>
                    <ChevronRight class="h-5 w-5 flex-none text-bb-texto-suave" />
                </Link>
                <Link :href="route('admin.convites.index')" :class="item">
                    <Mail class="h-5 w-5 flex-none" />
                    <span class="flex-1">Convites</span>
                    <span v-if="convites" class="text-[15px] font-medium text-bb-texto-suave">{{ convites }} aguardando</span>
                    <ChevronRight class="h-5 w-5 flex-none text-bb-texto-suave" />
                </Link>
                <Link :href="route('admin.limites')" :class="item">
                    <SlidersHorizontal class="h-5 w-5 flex-none" />
                    <span class="flex-1">Limites</span>
                    <span class="text-right text-[15px] font-medium text-bb-texto-suave">{{ cota }}/dia · {{ dolar(teto) }}</span>
                    <ChevronRight class="h-5 w-5 flex-none text-bb-texto-suave" />
                </Link>
            </nav>
        </div>
    </div>
</template>
