<script setup lang="ts">
// Botão de tema claro e escuro (C-113, opção A de docs/prototipos/botao-tema.png): a lua em pixels vira sol.
// A bolinha se anima primeiro; o app só muda de tema quando ela termina.
import { tema, trocarTema } from '@/composables/useAppearance';
import { criarBolinha, DURACAO } from '@/lib/bolinhaDoTema';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const botao = ref<HTMLButtonElement>();
const tela = ref<HTMLCanvasElement>();
/** O tema que a bolinha mostra: durante a animação, já é o próximo. */
const mostrado = ref(tema.value);
const apertado = ref(false);
/** Na primeira pintura, nada se mexe. */
const parado = ref(true);
let bolinha: ReturnType<typeof criarBolinha> | undefined;
let fim: ReturnType<typeof setTimeout> | undefined;

function mostrar(novo: typeof mostrado.value) {
    mostrado.value = novo;
    bolinha?.mostrar(novo);
}

function terminar() {
    clearTimeout(fim);
    fim = undefined;
    // Dois toques seguidos voltam ao tema de antes: aí não há o que trocar.
    if (mostrado.value !== tema.value) trocarTema();
}

function tocar() {
    mostrar(mostrado.value === 'escuro' ? 'claro' : 'escuro');
    clearTimeout(fim);
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) terminar();
    else fim = setTimeout(terminar, DURACAO + 50);
}

onMounted(() => {
    bolinha = criarBolinha(botao.value!, tela.value!, tema.value);
    requestAnimationFrame(() => requestAnimationFrame(() => (parado.value = false)));
});
onBeforeUnmount(() => {
    // Saiu da lista no meio da animação: a escolha vale assim mesmo.
    if (fim) terminar();
    bolinha?.desligar();
});
// O celular mudou de tema com o app aberto.
watch(tema, (novo) => {
    if (!fim && novo !== mostrado.value) mostrar(novo);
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
