<script setup lang="ts">
// Botão de tema claro e escuro (C-113, opção A de docs/prototipos/botao-tema.png): a lua em pixels vira sol.
import { tema, trocarTema } from '@/composables/useAppearance';
import { criarBolinha } from '@/lib/bolinhaDoTema';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const botao = ref<HTMLButtonElement>();
const tela = ref<HTMLCanvasElement>();
const apertado = ref(false);
/** Na primeira pintura, nada se mexe. */
const parado = ref(true);
let bolinha: ReturnType<typeof criarBolinha> | undefined;

onMounted(() => {
    bolinha = criarBolinha(botao.value!, tela.value!, tema.value);
    requestAnimationFrame(() => requestAnimationFrame(() => (parado.value = false)));
});
onBeforeUnmount(() => bolinha?.desligar());
watch(tema, (novo) => bolinha?.mostrar(novo));
</script>

<template>
    <button
        ref="botao"
        type="button"
        role="switch"
        aria-label="Modo escuro"
        :aria-checked="tema === 'escuro'"
        class="tb-bolinha [--tb-tam:36px]"
        :class="{ 'tb-apertado': apertado, 'tb-sem-animacao': parado }"
        @click="trocarTema"
        @pointerdown="apertado = true"
        @pointerup="apertado = false"
        @pointercancel="apertado = false"
        @pointerleave="apertado = false"
    >
        <span class="tb-clarao" aria-hidden="true"></span>
        <span class="tb-vidro" aria-hidden="true"><span class="tb-luz"></span></span>
        <span class="tb-halo" aria-hidden="true"><span class="tb-aro"></span></span>
        <canvas ref="tela" aria-hidden="true"></canvas>
    </button>
</template>
