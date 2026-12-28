<script setup lang="ts">
// Perguntas frequentes (passo 73a, design 5.13): uma resposta aberta por vez, sobre fundo cinza; tocar fora fecha.
import { voltarDaConta } from '@/lib/voltarDaConta';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronLeft, UserPlus } from 'lucide-vue-next';
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

defineProps<{ perguntas: { pergunta: string; resposta: string[]; indicar: boolean }[] }>();

const aberta = ref<number | null>(null);

const tocar = async (indice: number, evento: MouseEvent) => {
    const botao = evento.currentTarget as HTMLElement;
    aberta.value = aberta.value === indice ? null : indice;
    // A resposta que fechou acima puxa a lista: a pergunta tocada não pode sair da tela.
    await nextTick();
    botao.closest('li')?.scrollIntoView({ block: 'nearest' });
};

const tocarFora = (evento: MouseEvent) => {
    if (!(evento.target as Element).closest('[data-pergunta]')) aberta.value = null;
};
onMounted(() => document.addEventListener('click', tocarFora));
onBeforeUnmount(() => document.removeEventListener('click', tocarFora));
</script>

<template>
    <Head title="Perguntas frequentes" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="voltarDaConta()" class="-ml-2 grid h-11 w-11 flex-none place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[20px] tracking-tight">Perguntas frequentes</h1>
            </header>

            <ul class="mt-2 border-t border-bb-divisoria">
                <li v-for="(item, indice) in perguntas" :key="item.pergunta" data-pergunta class="scroll-my-3 border-b border-bb-divisoria">
                    <h2>
                        <button
                            type="button"
                            :id="`pergunta-${indice}`"
                            :aria-expanded="aberta === indice"
                            :aria-controls="`resposta-${indice}`"
                            class="flex min-h-14 w-full items-center gap-3 py-3 text-left text-base font-bold"
                            @click="tocar(indice, $event)"
                        >
                            <span class="flex-1">{{ item.pergunta }}</span>
                            <ChevronDown
                                class="h-5 w-5 flex-none text-bb-texto-suave transition-transform motion-reduce:transition-none"
                                :class="{ 'rotate-180': aberta === indice }"
                                aria-hidden="true"
                            />
                        </button>
                    </h2>
                    <div v-show="aberta === indice" :id="`resposta-${indice}`" role="region" :aria-labelledby="`pergunta-${indice}`" class="mb-4 rounded-xl bg-bb-campo px-4 py-3.5">
                        <p v-for="paragrafo in item.resposta" :key="paragrafo" class="mb-2 text-[16px] leading-relaxed last:mb-0">{{ paragrafo }}</p>
                        <Link
                            v-if="item.indicar"
                            :href="route('conta.indicar')"
                            class="mt-2 inline-flex h-11 items-center gap-2 rounded-xl bg-bb-botao px-4 text-sm font-bold text-bb-botao-texto"
                        >
                            <UserPlus class="h-4 w-4" aria-hidden="true" /> Indicar alguém
                        </Link>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</template>
