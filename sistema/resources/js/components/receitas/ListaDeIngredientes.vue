<script setup lang="ts">
// Os ingredientes, com as partes da receita como subtítulo (C-122).
import IconeMedida from '@/components/receitas/IconeMedida.vue';
import { separarMedidas } from '@/lib/medidas';
import { agruparPorParte } from '@/lib/partes';
import { computed } from 'vue';

const props = defineProps<{
    ingredientes: string[];
    /** Troca "colher" e "xícara" pelo desenho. */
    comIcones?: boolean;
}>();

const grupos = computed(() =>
    agruparPorParte(props.ingredientes).map(({ nome, itens }) => ({ nome, itens: itens.map((item) => (props.comIcones ? separarMedidas(item) : [item])) })),
);
</script>

<template>
    <template v-for="(grupo, g) in grupos" :key="g">
        <h3 v-if="grupo.nome" class="break-words border-t-2 border-bb-texto-suave pt-2 text-[17px] font-medium" :class="g ? 'mt-4' : 'mt-2'">
            {{ grupo.nome }}
        </h3>
        <ul>
            <li v-for="(partes, i) in grupo.itens" :key="i" class="break-words border-b border-bb-divisoria py-[7px] text-[15px] last:border-b-0">
                <!-- Tudo numa linha só: quebras aqui virariam espaços no texto. -->
                <template v-for="(parte, j) in partes" :key="j"><template v-if="typeof parte === 'string'">{{ parte }}</template><IconeMedida v-else v-bind="parte" /></template>
            </li>
        </ul>
    </template>
</template>
