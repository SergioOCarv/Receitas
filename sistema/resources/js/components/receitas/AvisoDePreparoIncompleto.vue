<script setup lang="ts">
// O link só trazia parte do modo de preparo (C-123). Some quando a receita é salva no formulário.
import PrecisaDeInternet from '@/components/PrecisaDeInternet.vue';
import { Link } from '@inertiajs/vue3';
import { CircleAlert, ExternalLink, Pencil } from 'lucide-vue-next';

defineProps<{ receita: { id: number; linkOrigem: string | null }; pode: boolean }>();

const botao = 'flex h-11 items-center justify-center gap-2 rounded-xl text-[14px] font-bold';
</script>

<template>
    <section
        class="mt-3.5 rounded-2xl bg-[color-mix(in_srgb,var(--bb-laranja)_13%,var(--bb-fundo))] p-4 text-[14px] leading-snug"
        aria-labelledby="titulo-preparo-incompleto"
    >
        <h2 id="titulo-preparo-incompleto" class="flex items-center gap-2 text-[15px] font-bold">
            <CircleAlert class="h-5 w-5 flex-none text-bb-laranja" aria-hidden="true" /> O preparo parece incompleto
        </h2>
        <p class="mt-1">
            O texto do link não traz todos os passos.
            {{ pode ? 'Veja o original e complete a receita. Se já estiver certa, toque em Completar e salve.' : 'Veja o original.' }}
        </p>
        <div class="mt-3 grid gap-2" :class="pode && receita.linkOrigem ? 'grid-cols-2' : ''">
            <a v-if="receita.linkOrigem" :href="receita.linkOrigem" target="_blank" rel="noopener noreferrer" :class="botao" class="bg-bb-fundo">
                <ExternalLink class="h-[18px] w-[18px]" aria-hidden="true" /> Ver original
            </a>
            <PrecisaDeInternet v-if="pode">
                <Link :href="route('receitas.edit', receita.id)" :class="botao" class="bg-bb-botao text-bb-botao-texto">
                    <Pencil class="h-[18px] w-[18px]" aria-hidden="true" /> Completar
                </Link>
            </PrecisaDeInternet>
        </div>
    </section>
</template>
