<script setup lang="ts">
// Tela da receita (passo 33, protótipo C): foto em cima sumindo para baixo, título por cima
// do fim da foto, etiquetas, ingredientes e modo de preparo. Sem a barra "Bom Bocado".
// Editar e apagar chegam no passo 34, a estrela no 35 e compartilhar na Fase 9.
import CapaSemFoto from '@/components/receitas/CapaSemFoto.vue';
import EtiquetaTipo from '@/components/receitas/EtiquetaTipo.vue';
import { corDoTipo } from '@/lib/tipos';
import type { ReceitaCompleta } from '@/types/receitas';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Share2, Star } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    receita: ReceitaCompleta;
    pode: { editar: boolean; apagar: boolean };
    status?: string | null;
}>();

const principal = computed(() => props.receita.tipos[0]?.slug);
const corDoPasso = computed(() => (principal.value ? corDoTipo(principal.value) : 'var(--bb-azul)'));
const rendimento = computed(() => [props.receita.porcoes, props.receita.tempo].filter(Boolean).join(' · '));

// bg-bb-fundo/85 não funciona com as cores em hexadecimal: a mistura é feita no CSS.
const botaoDoTopo = 'grid h-11 w-11 flex-none place-items-center rounded-full';
const fundoDoBotao = 'bg-[color-mix(in_srgb,var(--bb-fundo)_85%,transparent)]';
</script>

<template>
    <Head :title="receita.titulo" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <article class="relative mx-auto w-full max-w-[520px] pb-12">
            <div class="absolute inset-x-0 top-0 h-[27svh] min-h-[200px] [mask-image:linear-gradient(#000_40%,transparent)]">
                <img v-if="receita.foto" :src="receita.foto" alt="" class="h-full w-full object-cover" />
                <CapaSemFoto v-else :tipo="principal" rosquinha="-right-3 top-1.5 w-[190px] opacity-40" class="h-full w-full" />
            </div>

            <!-- z-10: sem ele o bloco do texto, que começa no topo, cobre os botões. -->
            <nav class="absolute inset-x-3 top-3 z-10 flex gap-2">
                <Link :href="route('receitas.index')" :class="[botaoDoTopo, fundoDoBotao]" aria-label="Voltar para as receitas">
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <button type="button" :class="[botaoDoTopo, fundoDoBotao]" class="ml-auto" :aria-label="receita.favorita ? 'Favorita' : 'Favoritar'" disabled>
                    <Star class="h-5 w-5" :class="receita.favorita ? 'fill-bb-laranja text-bb-laranja' : ''" />
                </button>
                <button type="button" :class="botaoDoTopo" class="bg-bb-laranja text-white opacity-55" aria-label="Compartilhar (em breve)" disabled>
                    <Share2 class="h-5 w-5" />
                </button>
            </nav>

            <div class="relative px-[18px] pt-[max(17svh,128px)]">
                <p v-if="status" role="status" class="mb-3 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

                <h1 class="mb-2.5 break-words font-titulo text-[27px] leading-[1.12]">{{ receita.titulo }}</h1>

                <div class="flex flex-wrap items-center gap-1.5">
                    <span
                        v-if="receita.rascunho"
                        class="inline-block rounded-md border-[1.5px] border-dashed border-bb-texto px-[6px] text-[11.5px] font-bold leading-[1.4]"
                    >
                        Rascunho
                    </span>
                    <EtiquetaTipo v-for="tipo in receita.tipos" :key="tipo.slug" :slug="tipo.slug" :nome="tipo.nome" />
                    <span v-if="rendimento" class="text-[12.5px] font-bold text-bb-texto-suave">{{ rendimento }}</span>
                </div>

                <p class="mt-2 text-[13px] text-bb-texto-suave">{{ receita.livro }} · {{ receita.autor ?? 'autor removido' }}</p>

                <p v-if="receita.descricao" class="mt-3 whitespace-pre-line break-words text-[15px] leading-snug">{{ receita.descricao }}</p>

                <template v-if="receita.ingredientes.length">
                    <h2 class="mb-1 mt-5 font-titulo text-[15px]">Ingredientes</h2>
                    <ul>
                        <li
                            v-for="(ingrediente, i) in receita.ingredientes"
                            :key="i"
                            class="break-words border-b border-bb-divisoria py-[7px] text-[15px]"
                        >
                            {{ ingrediente }}
                        </li>
                    </ul>
                </template>

                <template v-if="receita.passos.length">
                    <h2 class="mb-1 mt-5 font-titulo text-[15px]">Modo de preparo</h2>
                    <ol>
                        <li v-for="(passo, i) in receita.passos" :key="i" class="flex gap-3 border-b border-bb-divisoria py-2.5">
                            <span
                                class="grid h-6 w-6 flex-none place-items-center rounded-full text-[12px] font-bold text-white"
                                :style="{ background: corDoPasso }"
                                aria-hidden="true"
                            >
                                {{ i + 1 }}
                            </span>
                            <span class="min-w-0 break-words text-[15px] leading-snug">{{ passo }}</span>
                        </li>
                    </ol>
                </template>

                <a
                    v-if="receita.linkOrigem"
                    :href="receita.linkOrigem"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mt-6 flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-[15px] font-bold"
                >
                    Ver a receita original
                </a>
            </div>
        </article>
    </div>
</template>
