<script setup lang="ts">
// Uma linha da lista (protótipo C): foto quadrada de 68 px, título, estrela e etiquetas.
import EtiquetaTipo from '@/components/receitas/EtiquetaTipo.vue';
import { corDoTipo } from '@/lib/tipos';
import type { ItemDaLista } from '@/types/receitas';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    receita: ItemDaLista;
    href?: string;
}>();

// Sem foto: um quadrado com a cor do tipo principal, bem clara (o visual definitivo sai no passo 33).
const fundoSemFoto = computed(() => {
    const principal = props.receita.tipos[0]?.slug;
    return principal ? `color-mix(in srgb, ${corDoTipo(principal)} 22%, var(--bb-fundo))` : 'var(--bb-campo)';
});
</script>

<template>
    <component :is="href ? Link : 'div'" :href="href" class="flex items-center gap-3.5 border-b border-bb-divisoria py-[9px]">
        <img v-if="receita.miniatura" :src="receita.miniatura" alt="" class="h-[68px] w-[68px] flex-none rounded-[14px] object-cover" loading="lazy" />
        <span v-else class="h-[68px] w-[68px] flex-none rounded-[14px]" :style="{ background: fundoSemFoto }" aria-hidden="true" />

        <span class="min-w-0">
            <b class="mb-[5px] block text-base leading-[1.2] font-bold">
                {{ receita.titulo }}
                <span v-if="receita.favorita" class="text-bb-laranja" aria-label="Favorita">★</span>
            </b>
            <span class="flex flex-wrap gap-1">
                <span
                    v-if="receita.rascunho"
                    class="inline-block rounded-md border-[1.5px] border-dashed border-bb-texto px-[6px] text-[11.5px] font-bold leading-[1.4]"
                >
                    Rascunho
                </span>
                <EtiquetaTipo v-for="tipo in receita.tipos" :key="tipo.slug" :slug="tipo.slug" :nome="tipo.nome" />
            </span>
        </span>
    </component>
</template>
