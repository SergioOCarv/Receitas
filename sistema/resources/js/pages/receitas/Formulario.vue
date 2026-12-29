<script setup lang="ts">
// Formulário de receita (design 5.9): criar à mão (passo 32) e, no passo 34, editar.
// Só o título é obrigatório. Ingredientes e passos: um por linha.
import InputError from '@/components/InputError.vue';
import FolhaDeLivros from '@/components/livros/FolhaDeLivros.vue';
import EscolhaDeFoto from '@/components/receitas/EscolhaDeFoto.vue';
import { corDoTipo, TIPOS } from '@/lib/tipos';
import type { LivroDaLista, ReceitaNoFormulario } from '@/types/receitas';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronDown, ChevronLeft, LoaderCircle, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

const props = defineProps<{
    receita: ReceitaNoFormulario | null;
    /** Só na receita nova: na edição, o livro muda pelo "Mover". */
    livros?: LivroDaLista[];
    livroInicial?: number;
}>();

const form = useForm({
    titulo: props.receita?.titulo ?? '',
    foto: null as File | null,
    tirar_foto: false,
    rascunho: false,
    porcoes: props.receita?.porcoes ?? '',
    tempo: props.receita?.tempo ?? '',
    tipos: [...(props.receita?.tipos ?? [])],
    descricao: props.receita?.descricao ?? '',
    ingredientes: props.receita?.ingredientes ?? '',
    passos: props.receita?.passos ?? '',
    link_origem: props.receita?.linkOrigem ?? '',
    // Nulo: não há foto da página, e o campo nem vai.
    ...(props.receita && props.receita.letraCursiva !== null ? { letra_cursiva: props.receita.letraCursiva } : {}),
    ...(props.receita ? {} : { livro_id: props.livroInicial ?? null }),
});

const titulo = props.receita ? 'Editar receita' : 'Nova receita';
const voltarPara = props.receita ? route('receitas.show', props.receita.id) : route('receitas.index');

const escolhendoLivro = ref(false);
const livroEscolhido = computed(() => props.livros?.find((livro) => livro.id === form.livro_id));
function escolherLivro(livro: number | null) {
    form.livro_id = livro;
    form.clearErrors('livro_id');
    escolhendoLivro.value = false;
}

// A foto que a receita já tem, até a pessoa mandar remover.
const fotoAtual = computed(() => (form.tirar_foto ? null : (props.receita?.foto ?? null)));

// Prévia da foto escolhida, antes de enviar. HEIC o navegador nem sempre mostra:
// aí aparece o nome do arquivo, e o servidor converte a foto do mesmo jeito.
const previa = ref<string | null>(null);
const semPrevia = ref(false);

function escolherFoto(evento: Event) {
    const arquivo = (evento.target as HTMLInputElement).files?.[0] ?? null;
    form.foto = arquivo;
    form.clearErrors('foto');
    semPrevia.value = false;
    trocarPrevia(arquivo ? URL.createObjectURL(arquivo) : null);
}

// O aviso de erro de um campo some assim que a pessoa mexe nele.
function limparErro(evento: Event) {
    const id = (evento.target as HTMLElement).id;
    if (id) form.clearErrors(id as never);
}

function descartarFoto() {
    form.foto = null;
    semPrevia.value = false;
    trocarPrevia(null);
}

function trocarPrevia(endereco: string | null) {
    if (previa.value) URL.revokeObjectURL(previa.value);
    previa.value = endereco;
}

onBeforeUnmount(() => trocarPrevia(null));

// Tipos: tocar liga ou desliga; a ordem dos toques vale, e o primeiro é o principal (dá a cor).
function alternarTipo(slug: string) {
    form.tipos = form.tipos.includes(slug) ? form.tipos.filter((s) => s !== slug) : [...form.tipos, slug];
    form.clearErrors(...(Object.keys(form.errors).filter((campo) => campo.startsWith('tipos')) as never[]));
}

const avisoSemCursiva = props.receita?.letraCursiva
    ? 'Ao salvar como receita, a foto original será apagada.'
    : 'Marque se a receita foi escrita à mão e você quer guardar a foto dela.';

const formulario = ref<HTMLFormElement | null>(null);

// O botão de rascunho não é de envio (senão o Enter o acionaria): confere o título aqui.
function salvarRascunho() {
    if (formulario.value?.reportValidity()) salvar(true);
}

const erroDosTipos = computed(() => Object.entries(form.errors).find(([campo]) => campo.startsWith('tipos'))?.[1]);

// Na edição vai como POST com _method=put: o PHP não lê arquivo num PUT de verdade.
// Enviar pelo teclado vale como "Salvar como receita".
function salvar(comoRascunho = false) {
    form.rascunho = comoRascunho;
    const receita = props.receita;

    form.transform((dados) => (receita ? { ...dados, _method: 'put' } : dados)).post(
        receita ? route('receitas.update', receita.id) : route('receitas.store'),
        { preserveScroll: (pagina) => Object.keys(pagina.props.errors).length > 0 },
    );
}

const campo =
    'block w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
const rotulo = 'text-sm font-bold';
const botaoDeSalvar = 'flex h-10 items-center justify-center gap-1.5 rounded-xl text-[14px] font-bold disabled:opacity-60';
const botaoDaFoto = 'flex h-11 items-center justify-center gap-2 rounded-xl bg-bb-campo text-[14px] font-bold';
</script>

<template>
    <Head :title="titulo" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-32">
            <header class="flex items-center gap-1 py-3">
                <Link :href="voltarPara" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">{{ titulo }}</h1>
            </header>

            <form id="formulario-receita" ref="formulario" @submit.prevent="salvar(false)" @input="limparErro" class="mt-2 flex flex-col gap-5">
                <div class="grid gap-2">
                    <label for="titulo" :class="rotulo">Título</label>
                    <input id="titulo" v-model="form.titulo" required maxlength="120" placeholder="Ex.: Bolo de cenoura" :class="[campo, 'h-12']" />
                    <InputError :message="form.errors.titulo" />
                </div>

                <div v-if="livros && livros.length > 1" class="grid gap-2">
                    <span id="rotulo-livro" :class="rotulo">Livro</span>
                    <button
                        type="button"
                        :class="[campo, 'flex h-12 items-center justify-between gap-3 text-left']"
                        aria-labelledby="rotulo-livro livro-escolhido"
                        aria-haspopup="dialog"
                        @click="escolhendoLivro = true"
                    >
                        <span id="livro-escolhido" class="truncate">{{ livroEscolhido?.nome ?? 'Escolher' }}</span>
                        <ChevronDown class="h-4 w-4 flex-none text-bb-laranja" aria-hidden="true" />
                    </button>
                    <InputError :message="form.errors.livro_id" />
                </div>

                <div class="grid gap-2">
                    <span :class="rotulo">Foto</span>
                    <div v-if="previa" class="relative">
                        <img v-if="!semPrevia" :src="previa" alt="Prévia da foto" class="aspect-[4/3] w-full rounded-2xl object-cover" @error="semPrevia = true" />
                        <div v-else class="flex min-h-28 flex-col justify-center gap-1 rounded-2xl bg-bb-campo px-4 py-4 pr-14 text-[15px]">
                            <b class="break-all">{{ form.foto?.name }}</b>
                            <span class="text-bb-texto-suave">Foto escolhida. Ela aparece depois de salvar.</span>
                        </div>
                        <button
                            type="button"
                            class="absolute right-2 top-2 grid h-10 w-10 place-items-center rounded-full bg-black/60 text-white"
                            aria-label="Remover foto"
                            @click="descartarFoto"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>
                    <template v-else>
                        <img v-if="fotoAtual" :src="fotoAtual" alt="Foto atual" class="aspect-[4/3] w-full rounded-2xl object-cover" />
                        <EscolhaDeFoto @escolher="escolherFoto" />
                        <button v-if="fotoAtual" type="button" :class="botaoDaFoto" @click="form.tirar_foto = true">
                            <X class="h-4 w-4" />
                            Remover foto
                        </button>
                    </template>
                    <InputError :message="form.errors.foto" />
                </div>

                <div v-if="form.letra_cursiva !== undefined" class="grid gap-2">
                    <label class="flex items-center gap-3 rounded-xl bg-bb-campo px-4 py-3">
                        <input id="letra_cursiva" v-model="form.letra_cursiva" type="checkbox" class="h-5 w-5 flex-none accent-bb-laranja" aria-describedby="dica-da-cursiva" />
                        <span class="text-[15px] font-bold leading-snug">Letra cursiva (guardar a foto original)</span>
                    </label>
                    <p id="dica-da-cursiva" role="status" class="text-[13px] leading-snug text-bb-texto-suave">
                        {{ form.letra_cursiva ? 'A foto fica no botão “Ver a receita original”, para todos do livro.' : avisoSemCursiva }}
                    </p>
                    <InputError :message="form.errors.letra_cursiva" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <label for="porcoes" :class="rotulo">Porções</label>
                        <input id="porcoes" v-model="form.porcoes" maxlength="40" placeholder="Ex.: 8 fatias" :class="[campo, 'h-12']" />
                        <InputError :message="form.errors.porcoes" />
                    </div>
                    <div class="grid gap-2">
                        <label for="tempo" :class="rotulo">Tempo</label>
                        <input id="tempo" v-model="form.tempo" maxlength="40" placeholder="Ex.: 40 min" :class="[campo, 'h-12']" />
                        <InputError :message="form.errors.tempo" />
                    </div>
                </div>

                <fieldset class="grid gap-2">
                    <legend :class="rotulo">Tipos</legend>
                    <p class="-mt-1 text-[13px] text-bb-texto-suave">O primeiro que você escolher dá a cor da receita.</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="tipo in TIPOS"
                            :key="tipo.slug"
                            type="button"
                            class="flex h-9 items-center gap-1.5 rounded-[10px] px-3 text-[13px] font-bold"
                            :class="form.tipos.includes(tipo.slug) ? 'text-white' : 'bg-bb-campo'"
                            :style="form.tipos.includes(tipo.slug) ? { background: corDoTipo(tipo.slug) } : {}"
                            :aria-pressed="form.tipos.includes(tipo.slug)"
                            @click="alternarTipo(tipo.slug)"
                        >
                            <i class="inline-block h-[9px] w-[9px] rounded-full" :style="{ background: form.tipos.includes(tipo.slug) ? '#fff' : corDoTipo(tipo.slug) }" />
                            {{ tipo.nome }}
                            <span v-if="form.tipos[0] === tipo.slug" class="ml-0.5 rounded bg-white/25 px-1 text-[10px] uppercase tracking-wide">cor</span>
                        </button>
                    </div>
                    <InputError :message="erroDosTipos" />
                </fieldset>

                <div class="grid gap-2">
                    <label for="ingredientes" :class="rotulo">Ingredientes</label>
                    <textarea
                        id="ingredientes"
                        v-model="form.ingredientes"
                        aria-describedby="dica-das-partes"
                        rows="6"
                        :placeholder="'Um por linha. Ex.:\n3 cenouras\n2 xícaras de açúcar\n\nCobertura:\n1 lata de leite condensado'"
                        :class="[campo, 'py-3 leading-relaxed']"
                    />
                    <p id="dica-das-partes" class="text-[13px] leading-snug text-bb-texto-suave">Para separar em partes, escreva o nome com dois-pontos (Cobertura:) e os ingredientes embaixo.</p>
                    <InputError :message="form.errors.ingredientes" />
                </div>

                <div class="grid gap-2">
                    <label for="passos" :class="rotulo">Modo de preparo</label>
                    <textarea
                        id="passos"
                        v-model="form.passos"
                        rows="6"
                        :placeholder="'Um passo por linha. Ex.:\nBata tudo no liquidificador.\nAsse por 40 minutos.'"
                        :class="[campo, 'py-3 leading-relaxed']"
                    />
                    <InputError :message="form.errors.passos" />
                </div>

                <div class="grid gap-2">
                    <label for="descricao" :class="rotulo">Observações</label>
                    <textarea id="descricao" v-model="form.descricao" rows="3" maxlength="1000" placeholder="Opcional" :class="[campo, 'py-3']" />
                    <InputError :message="form.errors.descricao" />
                </div>

                <div class="grid gap-2">
                    <label for="link_origem" :class="rotulo">Link da receita original</label>
                    <input
                        id="link_origem"
                        v-model="form.link_origem"
                        type="url"
                        inputmode="url"
                        maxlength="2048"
                        placeholder="Opcional. Ex.: https://…"
                        :class="[campo, 'h-12']"
                    />
                    <InputError :message="form.errors.link_origem" />
                </div>
            </form>
        </div>

        <FolhaDeLivros v-if="livros" v-model:aberta="escolhendoLivro" titulo="Guardar em" :livros="livros" :escolhido="form.livro_id" @escolher="escolherLivro" />

        <!-- Botão fixo embaixo, sempre à mão no celular. -->
        <div class="fixed inset-x-0 bottom-0 border-t border-bb-divisoria bg-bb-fundo">
            <div class="mx-auto w-full max-w-[520px] px-[18px] pb-[max(14px,env(safe-area-inset-bottom))] pt-3">
                <div v-if="form.progress" class="mb-2 h-1.5 overflow-hidden rounded-full bg-bb-campo">
                    <div class="h-full bg-bb-laranja transition-all" :style="{ width: `${form.progress.percentage ?? 0}%` }" />
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" :class="botaoDeSalvar" class="bg-bb-campo" :disabled="form.processing" @click="salvarRascunho">
                        <LoaderCircle v-if="form.processing && form.rascunho" class="h-4 w-4 animate-spin" />
                        Salvar rascunho
                    </button>
                    <button type="submit" form="formulario-receita" :class="botaoDeSalvar" class="bg-bb-botao text-bb-botao-texto" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing && !form.rascunho" class="h-4 w-4 animate-spin" />
                        Salvar como receita
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
