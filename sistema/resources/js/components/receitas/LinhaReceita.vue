<script setup lang="ts">
// Uma linha da lista (protótipo C): foto quadrada de 68 px, título, estrela e etiquetas.
import CapaSemFoto from '@/components/receitas/CapaSemFoto.vue';
import EtiquetaCursiva from '@/components/receitas/EtiquetaCursiva.vue';
import EtiquetaTipo from '@/components/receitas/EtiquetaTipo.vue';
import type { ItemDaLista } from '@/types/receitas';
import { Link } from '@inertiajs/vue3';

defineProps<{
    receita: ItemDaLista;
    href?: string;
}>();
</script>

<template>
    <component :is="href ? Link : 'div'" :href="href" class="flex items-center gap-3.5 border-b border-bb-divisoria py-[9px]">
        <img v-if="receita.miniatura" :src="receita.miniatura" alt="" class="h-[68px] w-[68px] flex-none rounded-[14px] object-cover" loading="lazy" />
        <CapaSemFoto v-else :tipo="receita.tipos[0]?.slug" rosquinha="left-[5px] top-[5px] w-[58px] opacity-85" class="h-[68px] w-[68px] flex-none rounded-[14px]" />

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
                <EtiquetaCursiva v-if="receita.letraCursiva" />
            </span>
        </span>
    </component>
</template>
