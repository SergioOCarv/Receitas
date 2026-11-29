<script setup lang="ts">
// Ícone B do Bom Bocado (resources/icone/bom-bocado.svg), em linha para não depender do endereço do app.
import { useId } from 'vue';

// Id próprio da máscara da mordida: dois logos na mesma página não se atrapalham.
const mascara = `mordida-${useId()}`;
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" role="img" aria-label="Bom Bocado">
        <rect width="100" height="100" rx="26" fill="#4FB3FF" />
        <defs>
            <mask :id="mascara">
                <rect width="100" height="100" fill="#fff" />
                <circle cx="80" cy="30" r="11" fill="#000" />
                <circle cx="88" cy="46" r="9" fill="#000" />
                <circle cx="70" cy="19" r="9" fill="#000" />
            </mask>
        </defs>
        <g :mask="`url(#${mascara})`" transform="rotate(-18 50 50)">
            <ellipse cx="50" cy="54" rx="34" ry="29" fill="#F7C98B" />
            <ellipse cx="50" cy="49" rx="30" ry="24" fill="#6B3E26" />
            <circle cx="31" cy="66" r="5" fill="#6B3E26" />
            <circle cx="46" cy="71" r="4.5" fill="#6B3E26" />
            <circle cx="63" cy="69" r="5" fill="#6B3E26" />
            <ellipse cx="50" cy="50" rx="9" ry="7" fill="#4FB3FF" />
            <rect x="26" y="38.4" width="8" height="3.2" rx="1.6" fill="#fff" transform="rotate(30 30 40)" />
            <rect x="36" y="28.4" width="8" height="3.2" rx="1.6" fill="#FF6FA5" transform="rotate(-20 40 30)" />
            <rect x="59" y="31.4" width="8" height="3.2" rx="1.6" fill="#FFD23F" transform="rotate(40 63 33)" />
            <rect x="62" y="53.4" width="8" height="3.2" rx="1.6" fill="#fff" transform="rotate(-30 66 55)" />
            <rect x="32" y="56.4" width="8" height="3.2" rx="1.6" fill="#FF6FA5" transform="rotate(15 36 58)" />
            <rect x="50" y="61.4" width="8" height="3.2" rx="1.6" fill="#FFD23F" transform="rotate(70 54 63)" />
        </g>
    </svg>
</template>
