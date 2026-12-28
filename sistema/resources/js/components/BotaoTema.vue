<script setup lang="ts">
// Botão de tema claro e escuro (C-113, opção A de docs/prototipos/botao-tema.png): a lua em pixels vira sol.
// O app muda de tema no meio da animação da bolinha, quando ela mesma muda de cor.
import { tema, trocarTema } from '@/composables/useAppearance';
import { criarBolinha, DURACAO } from '@/lib/bolinhaDoTema';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const botao = ref<HTMLButtonElement>();
const tela = ref<HTMLCanvasElement>();
/** O tema que a bolinha mostra: desde o toque, já é o próximo. */
const mostrado = ref(tema.value);
const apertado = ref(false);
/** Na primeira pintura, nada se mexe. */
const parado = ref(true);
let bolinha: ReturnType<typeof criarBolinha> | undefined;
let espera: ReturnType<typeof setTimeout> | undefined;

function mostrar(novo: typeof mostrado.value) {
    mostrado.value = novo;
    bolinha?.mostrar(novo);
}

function trocar() {
    clearTimeout(espera);
    espera = undefined;
    // Dois toques seguidos voltam ao tema de antes: aí não há o que trocar.
    if (mostrado.value !== tema.value) trocarTema();
}

function tocar() {
    mostrar(mostrado.value === 'escuro' ? 'claro' : 'escuro');
    clearTimeout(espera);
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) trocar();
    else espera = setTimeout(trocar, DURACAO / 2);
}

onMounted(() => {
    bolinha = criarBolinha(botao.value!, tela.value!, tema.value);
    requestAnimationFrame(() => requestAnimationFrame(() => (parado.value = false)));
});
onBeforeUnmount(() => {
    // Saiu da lista antes da troca: a escolha vale assim mesmo.
    if (espera) trocar();
    bolinha?.desligar();
});
// O celular mudou de tema com o app aberto.
watch(tema, (novo) => {
    if (!espera && novo !== mostrado.value) mostrar(novo);
});
</script>

<template>
    <button
        ref="botao"
        type="button"
        role="switch"
        aria-label="Modo escuro"
        :aria-checked="mostrado === 'escuro'"
        class="tb-bolinha [--tb-tam:36px]"
        :class="{ 'tb-apertado': apertado, 'tb-sem-animacao': parado }"
        @click="tocar"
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
