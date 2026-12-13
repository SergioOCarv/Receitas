<script setup lang="ts">
// Receita sem foto (opção A, escolhida no passo 33): fundo na cor do tipo principal com a
// rosquinha do ícone em branco. Sem tipo, usa o azul do ícone do app.
// O tamanho do quadro vem de quem usa; a `rosquinha` posiciona o desenho dentro dele.
import { corDoTipo } from '@/lib/tipos';
import { computed, useId } from 'vue';

const props = defineProps<{
    tipo?: string;
    rosquinha: string;
}>();

const mascara = useId();
const fundo = computed(() => (props.tipo ? corDoTipo(props.tipo) : 'var(--bb-azul)'));
</script>

<template>
    <span class="relative block overflow-hidden" :style="{ background: fundo }" aria-hidden="true">
        <svg class="absolute" :class="rosquinha" viewBox="0 0 100 100">
            <defs>
                <mask :id="mascara">
                    <rect width="100" height="100" fill="#fff" />
                    <circle cx="80" cy="30" r="11" fill="#000" />
                    <circle cx="88" cy="46" r="9" fill="#000" />
                    <circle cx="70" cy="19" r="9" fill="#000" />
                    <ellipse cx="50" cy="50" rx="9" ry="7" fill="#000" />
                </mask>
            </defs>
            <g :mask="`url(#${mascara})`" transform="rotate(-18 50 50)" fill="#fff">
                <ellipse cx="50" cy="54" rx="34" ry="29" />
                <circle cx="31" cy="72" r="5" />
                <circle cx="46" cy="80" r="4.5" />
                <circle cx="63" cy="76" r="5" />
            </g>
        </svg>
    </span>
</template>
