<script setup lang="ts">
// Chips de filtro da lista (passo 40). Um tipo por vez; "Favoritas" e "Rascunhos" somam (P49).
import { corDoTipo } from '@/lib/tipos';
import type { FiltrosDeChip, TipoDaReceita } from '@/types/receitas';
import { onMounted, ref } from 'vue';

const props = defineProps<{
    tipos: TipoDaReceita[];
    /** Quantos rascunhos existem. */
    rascunhos: number;
    filtros: FiltrosDeChip;
}>();

const emit = defineEmits<{ mudar: [filtros: FiltrosDeChip] }>();

const faixa = ref<HTMLElement>();

// Ao abrir a lista já filtrada, o chip ativo do fim da faixa precisa aparecer. A conta é
// refeita quando as fontes chegam, porque elas alargam os chips.
function mostrarAtivo() {
    const ativo = faixa.value?.querySelector<HTMLElement>('[data-tipo][aria-pressed="true"]');
    if (faixa.value && ativo) {
        faixa.value.scrollLeft = ativo.offsetLeft - (faixa.value.clientWidth - ativo.offsetWidth) / 2;
    }
}

onMounted(() => {
    mostrarAtivo();
    document.fonts?.ready.then(mostrarAtivo);
});

const mudar = (parte: Partial<FiltrosDeChip>) => emit('mudar', { ...props.filtros, ...parte });

const chip = 'flex h-10 flex-none items-center gap-1.5 whitespace-nowrap rounded-[10px] border-[1.5px] px-3 text-[13px] font-bold';
const solto = 'border-transparent bg-bb-campo';
const cheio = 'border-bb-texto bg-bb-texto text-bb-fundo';
</script>

<template>
    <div ref="faixa" role="group" aria-label="Filtros" class="relative flex gap-[7px] overflow-x-auto px-[18px] py-2.5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
        <button
            type="button"
            :class="[chip, !filtros.tipo && !filtros.favoritas && !filtros.rascunhos ? cheio : solto]"
            :aria-pressed="!filtros.tipo && !filtros.favoritas && !filtros.rascunhos"
            @click="emit('mudar', { tipo: '', favoritas: false, rascunhos: false })"
        >
            Todas
        </button>
        <button type="button" :class="[chip, filtros.favoritas ? cheio : solto]" :aria-pressed="filtros.favoritas" @click="mudar({ favoritas: !filtros.favoritas })">
            <span aria-hidden="true">★</span> Favoritas
        </button>
        <button
            v-if="rascunhos || filtros.rascunhos"
            type="button"
            :class="[chip, filtros.rascunhos ? cheio : 'border-dashed border-bb-texto']"
            :aria-pressed="filtros.rascunhos"
            @click="mudar({ rascunhos: !filtros.rascunhos })"
        >
            Rascunhos <span v-if="rascunhos" class="tabular-nums">{{ rascunhos }}</span>
        </button>
        <button
            v-for="tipo in tipos"
            :key="tipo.slug"
            data-tipo
            type="button"
            :class="[chip, filtros.tipo === tipo.slug ? 'border-transparent text-white' : solto]"
            :style="filtros.tipo === tipo.slug ? { background: corDoTipo(tipo.slug) } : undefined"
            :aria-pressed="filtros.tipo === tipo.slug"
            @click="mudar({ tipo: filtros.tipo === tipo.slug ? '' : tipo.slug })"
        >
            <i class="h-[9px] w-[9px] rounded-full" :style="{ background: filtros.tipo === tipo.slug ? '#fff' : corDoTipo(tipo.slug) }" aria-hidden="true" />
            {{ tipo.nome }}
        </button>
    </div>
</template>
