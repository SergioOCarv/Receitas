<script setup lang="ts">
// Quem usa o app: consumo do mês, bloquear e desbloquear (passo 62).
import BolinhaUsuario from '@/components/BolinhaUsuario.vue';
import { Sheet, SheetClose, SheetContent, SheetDescription, SheetTitle } from '@/components/ui/sheet';
import { dolar } from '@/lib/dolar';
import { contar } from '@/lib/plural';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, LoaderCircle } from 'lucide-vue-next';
import { ref } from 'vue';

interface Pessoa {
    id: number;
    nome: string;
    email: string;
    foto: string | null;
    leituras: number;
    gasto: number;
    /** "20/01/2027"; nulo é quem tem acesso. */
    bloqueadaEm: string | null;
    eu: boolean;
}

defineProps<{ mes: string; pessoas: Pessoa[]; semConta: number; status?: string }>();

/** Quem está na folha; o nome continua na tela enquanto ela desce. */
const escolhida = ref<Pessoa | null>(null);
const aberta = ref(false);
const confirmar = (pessoa: Pessoa) => {
    escolhida.value = pessoa;
    aberta.value = true;
};

const form = useForm({});
const bloquear = () => {
    if (!escolhida.value) return;
    form.post(route('admin.pessoas.bloquear', escolhida.value.id), { preserveScroll: true, onSuccess: () => (aberta.value = false) });
};
const desbloquear = (pessoa: Pessoa) => form.post(route('admin.pessoas.desbloquear', pessoa.id), { preserveScroll: true });

const uso = (pessoa: Pessoa) => (pessoa.leituras ? `${contar(pessoa.leituras, 'leitura', 'leituras')} · ${dolar(pessoa.gasto)}` : 'Nenhuma leitura');
</script>

<template>
    <Head title="Pessoas" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('admin.painel')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">Pessoas</h1>
            </header>

            <p v-if="status" role="status" class="mb-3 break-words rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>
            <p class="text-[13.5px] text-bb-texto-suave">Leituras e gasto estimado em {{ mes }}.</p>

            <ul>
                <li v-for="pessoa in pessoas" :key="pessoa.id" class="flex items-center gap-3 border-b border-bb-divisoria py-3">
                    <BolinhaUsuario :id="pessoa.id" :nome="pessoa.nome" :foto="pessoa.foto" class="h-10 w-10 text-base" :class="{ 'opacity-50': pessoa.bloqueadaEm }" />
                    <div class="min-w-0 flex-1">
                        <b class="block break-words text-[15.5px] leading-tight">{{ pessoa.nome }}{{ pessoa.eu ? ' (você)' : '' }}</b>
                        <span class="block text-[13.5px] text-bb-texto-suave">{{ uso(pessoa) }}</span>
                        <span v-if="pessoa.bloqueadaEm" class="block text-[13.5px] font-bold">Acesso bloqueado em {{ pessoa.bloqueadaEm }}</span>
                    </div>
                    <button
                        v-if="pessoa.bloqueadaEm"
                        type="button"
                        :disabled="form.processing"
                        class="h-11 flex-none rounded-xl bg-bb-botao px-3.5 text-sm font-bold text-bb-botao-texto disabled:opacity-60"
                        :aria-label="`Desbloquear ${pessoa.nome}`"
                        @click="desbloquear(pessoa)"
                    >
                        Desbloquear
                    </button>
                    <button
                        v-else-if="!pessoa.eu"
                        type="button"
                        :disabled="form.processing"
                        class="h-11 flex-none rounded-xl bg-bb-campo px-3.5 text-sm font-bold disabled:opacity-60"
                        :aria-label="`Bloquear ${pessoa.nome}`"
                        @click="confirmar(pessoa)"
                    >
                        Bloquear
                    </button>
                </li>
            </ul>
            <p v-if="semConta" class="mt-3 text-[13.5px] text-bb-texto-suave">Contas excluídas: {{ dolar(semConta) }}</p>
        </div>

        <Sheet v-model:open="aberta">
            <SheetContent side="bottom" class="rounded-t-[22px] border-bb-divisoria bg-bb-fundo px-[18px] pb-6 pt-5 text-bb-texto">
                <SheetTitle class="break-words pr-8 text-left font-titulo text-[15px] text-bb-texto">Bloquear {{ escolhida?.nome }}?</SheetTitle>
                <SheetDescription class="mb-4 mt-1.5 break-words text-left text-[15px] leading-snug text-bb-texto-suave">
                    {{ escolhida?.email }} sai do app em todos os aparelhos e não consegue entrar. As receitas continuam nos livros compartilhados, e você
                    pode desbloquear quando quiser.
                </SheetDescription>
                <div class="grid gap-2.5">
                    <button
                        type="button"
                        :disabled="form.processing"
                        class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 text-base font-bold text-white disabled:opacity-60"
                        @click="bloquear"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Bloquear
                    </button>
                    <SheetClose class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-base font-bold">Cancelar</SheetClose>
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>
