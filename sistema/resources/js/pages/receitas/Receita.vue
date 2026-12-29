<script setup lang="ts">
// Tela da receita (passo 33, protótipo C): foto em cima sumindo para baixo, título por cima
// do fim da foto, etiquetas, ingredientes e modo de preparo. Sem a barra "Bom Bocado".
// Editar e apagar ficam nos três pontos (passo 34) e a estrela favorita (35). Compartilhar como imagem: passos 64 e 65.
import AvisoDeConferencia from '@/components/receitas/AvisoDeConferencia.vue';
import AvisoDePreparoIncompleto from '@/components/receitas/AvisoDePreparoIncompleto.vue';
import CapaSemFoto from '@/components/receitas/CapaSemFoto.vue';
import FolhaDeLivros from '@/components/livros/FolhaDeLivros.vue';
import FolhaTirarDoLivro from '@/components/receitas/FolhaTirarDoLivro.vue';
import PrecisaDeInternet from '@/components/PrecisaDeInternet.vue';
import EtiquetaCursiva from '@/components/receitas/EtiquetaCursiva.vue';
import EtiquetaTipo from '@/components/receitas/EtiquetaTipo.vue';
import PaginasDaReceita from '@/components/receitas/PaginasDaReceita.vue';
import IconeRendimento from '@/components/receitas/IconeRendimento.vue';
import ListaDeIngredientes from '@/components/receitas/ListaDeIngredientes.vue';
import { compartilharImagens } from '@/lib/compartilharImagens';
import { enderecoDaLista } from '@/lib/enderecoDaLista';
import { gerarImagens } from '@/lib/imagemDaReceita';
import { guardarReceita } from '@/lib/receitasGuardadas';
import { barrado, RECADO_DA_ESTRELA, semInternet } from '@/lib/semInternet';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useTelaLigada } from '@/composables/useTelaLigada';
import { corDoTipo } from '@/lib/tipos';
import type { LivroDaLista, ReceitaCompleta } from '@/types/receitas';
import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import { ArrowLeft, BookX, Copy, FolderInput, EllipsisVertical, FileText, LoaderCircle, Pencil, RotateCw, Share2, Star, Trash2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    receita: ReceitaCompleta;
    pode: { editar: boolean; lerDeNovo: boolean; apagar: boolean; tirarDoLivro: boolean };
    /** Fotos das páginas de que ela foi lida; só para quem pode editar. */
    paginas: string[];
    /** Fotos da receita em letra cursiva, para todos do livro (C-125). */
    originais: string[];
    /** Vazio: não é o autor, ou só tem um livro. */
    livrosParaMover: LivroDaLista[];
    /** Todos os livros da pessoa, para copiar. */
    livros: LivroDaLista[];
    status?: string | null;
}>();

useTelaLigada();

// Fica no celular, para abrir sem internet (passo 67). A cópia acompanha o que mudar nesta tela.
const pagina = usePage();
watch(
    () => props.receita,
    () => guardarReceita(pagina),
    { immediate: true },
);

// "Ler de novo" (passo 57): enquanto a leitura não termina, a tela pergunta de tempos em tempos.
const formLer = useForm({});
const { start: perguntar, stop: pararDePerguntar } = usePoll(4000, { only: ['receita', 'pode'] }, { autoStart: false });
watch(
    () => props.receita.lendo,
    (lendo) => (lendo ? perguntar() : pararDePerguntar()),
    { immediate: true },
);

// "Conferi" (passo 56b): o aviso some e as fotos das páginas são apagadas.
const vendoPaginas = ref(false);
const vendoOriginal = ref(false);
const formConferir = useForm({});
function conferir() {
    formConferir.post(route('receitas.conferir', props.receita.id), {
        preserveScroll: true,
        replace: true,
        onSuccess: () => (vendoPaginas.value = false),
    });
}

const tirando = ref(false);

const movendo = ref(false);
const formMover = useForm({ livro_id: null as number | null });
function mover(livro: number | null) {
    formMover.livro_id = livro;
    formMover.post(route('receitas.mover', props.receita.id), { onSuccess: () => (movendo.value = false) });
}

const copiando = ref(false);
const formCopiar = useForm({ livro_id: null as number | null });
function copiar(livro: number | null) {
    formCopiar.livro_id = livro;
    formCopiar.post(route('receitas.copiar', props.receita.id), { onSuccess: () => (copiando.value = false) });
}

// A estrela muda na hora. Ao terminar o envio ela volta ao que o servidor diz: se ele
// recusar (ou a rede cair), desfaz sozinha.
const favorita = ref(props.receita.favorita);
const enviando = ref(false);
watch(
    () => props.receita.favorita,
    (valor) => (favorita.value = valor),
);

function alternarFavorita() {
    if (enviando.value || barrado(RECADO_DA_ESTRELA)) return;
    favorita.value = !favorita.value;

    router.visit(route(favorita.value ? 'receitas.favoritar' : 'receitas.desfavoritar', props.receita.id), {
        method: favorita.value ? 'post' : 'delete',
        async: true, // quem volta para a lista antes da resposta não é trazido de novo para cá
        showProgress: true,
        replace: true,
        preserveScroll: true,
        preserveState: true,
        onStart: () => (enviando.value = true),
        onFinish: () => {
            enviando.value = false;
            favorita.value = props.receita.favorita;
        },
    });
}

// Tudo o que está nos três pontos precisa do servidor.
const menuAberto = ref(false);
const mudarMenu = (abrir: boolean) => (menuAberto.value = abrir && !barrado());

// Compartilhar como imagem. As imagens prontas ficam guardadas só enquanto falta o segundo toque.
const podeCompartilhar = computed(() => props.receita.ingredientes.length > 0 || props.receita.passos.length > 0);
const gerando = ref(false);
const avisoDaImagem = ref('');
let prontas: File[] | null = null;
watch(
    () => props.receita,
    () => (prontas = null),
);

async function compartilhar() {
    if (gerando.value) return;
    gerando.value = true;
    avisoDaImagem.value = '';
    try {
        const insistindo = prontas !== null;
        const imagens = prontas ?? (await gerarImagens(props.receita));
        prontas = null;
        const resultado = await compartilharImagens(imagens, insistindo);
        if (resultado === 'tocar-de-novo') {
            prontas = imagens;
            avisoDaImagem.value = 'A imagem está pronta. Toque de novo no botão de compartilhar.';
        } else if (resultado === 'baixado') {
            avisoDaImagem.value = imagens.length > 1 ? 'Imagens baixadas. Elas estão nos downloads do aparelho.' : 'Imagem baixada. Ela está nos downloads do aparelho.';
        }
    } catch {
        avisoDaImagem.value = 'Não consegui gerar a imagem. Tente de novo.';
    } finally {
        gerando.value = false;
    }
}

const principal = computed(() => props.receita.tipos[0]?.slug);
const corDoPasso = computed(() => (principal.value ? corDoTipo(principal.value) : 'var(--bb-azul)'));
// Porções e tempo, cada um com o seu ícone; o que estiver vazio não aparece.
const rendimento = computed(() =>
    (['porcoes', 'tempo'] as const).flatMap((nome) => (props.receita[nome] ? [{ nome, texto: props.receita[nome] }] : [])),
);

// bg-bb-fundo/85 não funciona com as cores em hexadecimal: a mistura é feita no CSS.
const botaoDoTopo = 'grid h-11 w-11 flex-none place-items-center rounded-full';
const fundoDoBotao = 'bg-[color-mix(in_srgb,var(--bb-fundo)_85%,transparent)]';
const itemDoMenu = 'h-11 cursor-pointer gap-3 rounded-lg px-3 text-[15px] font-medium focus:bg-bb-campo';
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
                <Link :href="enderecoDaLista ?? route('receitas.index')" :class="[botaoDoTopo, fundoDoBotao]" aria-label="Voltar para as receitas">
                    <ArrowLeft class="h-5 w-5" />
                </Link>
                <button
                    type="button"
                    :class="[botaoDoTopo, fundoDoBotao]"
                    class="ml-auto"
                    :aria-label="favorita ? 'Tirar das favoritas' : 'Favoritar'"
                    :aria-pressed="favorita"
                    :aria-disabled="semInternet"
                    @click="alternarFavorita"
                >
                    <Star class="h-5 w-5" :class="[favorita && 'fill-bb-laranja text-bb-laranja', semInternet && 'opacity-40']" />
                </button>
                <button
                    v-if="podeCompartilhar"
                    type="button"
                    :class="botaoDoTopo"
                    class="border-[1.5px] border-white bg-bb-laranja text-white"
                    aria-label="Compartilhar como imagem"
                    :aria-busy="gerando"
                    @click="compartilhar"
                >
                    <LoaderCircle v-if="gerando" class="h-5 w-5 animate-spin" />
                    <Share2 v-else class="h-5 w-5" />
                </button>
                <!-- Sem :modal="false", fechar o menu trava os toques na folha que ele abre. -->
                <DropdownMenu :modal="false" :open="menuAberto" @update:open="mudarMenu">
                    <DropdownMenuTrigger :class="[botaoDoTopo, fundoDoBotao]" aria-label="Mais opções" :aria-disabled="semInternet">
                        <EllipsisVertical class="h-5 w-5" :class="{ 'opacity-40': semInternet }" />
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="min-w-44 rounded-xl border-bb-divisoria bg-bb-fundo text-bb-texto">
                        <DropdownMenuItem v-if="pode.editar" as-child :class="[itemDoMenu, 'focus:text-bb-texto']">
                            <Link :href="route('receitas.edit', receita.id)"><Pencil /> Editar</Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem v-if="livrosParaMover.length" :class="[itemDoMenu, 'focus:text-bb-texto']" @select="movendo = true">
                            <FolderInput /> Mover para outro livro
                        </DropdownMenuItem>
                        <DropdownMenuItem :class="[itemDoMenu, 'focus:text-bb-texto']" @select="copiando = true">
                            <Copy /> Copiar para um livro meu
                        </DropdownMenuItem>
                        <DropdownMenuItem v-if="pode.apagar" as-child :class="[itemDoMenu, 'text-red-600 focus:text-red-600 dark:text-red-400 dark:focus:text-red-400']">
                            <Link :href="route('receitas.confirmar-apagar', receita.id)"><Trash2 /> Apagar</Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem v-if="pode.tirarDoLivro" :class="[itemDoMenu, 'focus:text-bb-texto']" @select="tirando = true">
                            <BookX /> Tirar do livro
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </nav>

            <div class="relative px-[18px] pt-[max(17svh,128px)]">
                <p v-if="status" role="status" class="mb-3 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

                <div role="status">
                    <p v-if="avisoDaImagem" class="mb-3 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ avisoDaImagem }}</p>
                </div>

                <h1 class="mb-2.5 break-words font-titulo text-[27px] leading-[1.12]">{{ receita.titulo }}</h1>

                <div class="flex flex-wrap items-center gap-1.5">
                    <span
                        v-if="receita.rascunho"
                        class="inline-block rounded-md border-[1.5px] border-dashed border-bb-texto px-[6px] text-[11.5px] font-bold leading-[1.4]"
                    >
                        Rascunho
                    </span>
                    <EtiquetaTipo v-for="tipo in receita.tipos" :key="tipo.slug" :slug="tipo.slug" :nome="tipo.nome" />
                    <EtiquetaCursiva v-if="receita.letraCursiva" />
                </div>

                <section
                    v-if="receita.rascunho && (receita.motivo || receita.lendo || pode.editar)"
                    class="mt-3.5 rounded-xl border-[1.5px] border-dashed border-bb-texto p-4"
                >
                    <div role="status">
                        <p v-if="receita.lendo" class="flex items-center gap-3 text-[15px] font-medium">
                            <LoaderCircle class="h-5 w-5 flex-none animate-spin" aria-hidden="true" /> Lendo a receita de novo…
                        </p>
                        <p v-else class="break-words text-[15px] font-medium leading-snug">{{ receita.motivo ?? 'Esta receita ainda não está pronta.' }}</p>
                    </div>
                    <PrecisaDeInternet v-if="pode.editar && !receita.lendo" class="mt-3.5">
                        <div class="flex flex-col gap-2">
                            <Link
                                :href="route('receitas.edit', receita.id)"
                                class="flex h-12 items-center justify-center gap-2 rounded-xl bg-bb-texto text-[15px] font-bold text-bb-fundo"
                            >
                                <Pencil class="h-[18px] w-[18px]" aria-hidden="true" /> Completar rascunho
                            </Link>
                            <button
                                v-if="paginas.length"
                                type="button"
                                class="flex h-12 items-center justify-center gap-2 rounded-xl bg-bb-campo text-[15px] font-bold"
                                @click="vendoPaginas = true"
                            >
                                <FileText class="h-[18px] w-[18px]" aria-hidden="true" /> Ver a página
                            </button>
                            <button
                                v-if="pode.lerDeNovo"
                                type="button"
                                class="flex h-12 items-center justify-center gap-2 rounded-xl bg-bb-campo text-[15px] font-bold disabled:opacity-60"
                                :disabled="formLer.processing"
                                @click="formLer.post(route('receitas.ler-de-novo', receita.id), { preserveScroll: true, replace: true })"
                            >
                                <RotateCw class="h-[18px] w-[18px]" aria-hidden="true" /> Ler de novo
                            </button>
                        </div>
                    </PrecisaDeInternet>
                </section>

                <AvisoDeConferencia
                    v-if="receita.conferir"
                    :duvidas="receita.conferir"
                    :pode="pode.editar"
                    :tem-pagina="paginas.length > 0"
                    :enviando="formConferir.processing"
                    @ver="vendoPaginas = true"
                    @conferi="conferir"
                />

                <AvisoDePreparoIncompleto v-if="receita.preparoIncompleto" :receita="receita" :pode="pode.editar" />

                <div v-if="rendimento.length" class="mt-2.5 flex flex-wrap gap-x-[18px] gap-y-1.5 text-[14px] font-bold text-bb-texto-suave">
                    <span v-for="item in rendimento" :key="item.nome" class="flex min-w-0 items-center gap-1.5">
                        <IconeRendimento :nome="item.nome" />
                        <span class="min-w-0 break-words">{{ item.texto }}</span>
                    </span>
                </div>

                <p class="mt-2 text-[13px] text-bb-texto-suave">{{ receita.livro }} · {{ receita.autor ?? 'autor removido' }}</p>

                <p v-if="receita.descricao" class="mt-3 whitespace-pre-line break-words text-[15px] leading-snug">{{ receita.descricao }}</p>

                <template v-if="receita.ingredientes.length">
                    <h2 class="mb-1 mt-5 font-titulo text-[15px]">Ingredientes</h2>
                    <ListaDeIngredientes :ingredientes="receita.ingredientes" com-icones />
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

                <!-- A cópia guardada no celular antes do C-125 não tem `originais`. -->
                <PrecisaDeInternet v-if="originais?.length" class="mt-6">
                    <button type="button" class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-bb-campo text-[15px] font-bold" @click="vendoOriginal = true">
                        <FileText class="h-[18px] w-[18px]" aria-hidden="true" /> Ver a receita original
                    </button>
                </PrecisaDeInternet>
                <a
                    v-if="receita.linkOrigem"
                    :href="receita.linkOrigem"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-[15px] font-bold" :class="originais?.length ? 'mt-2.5' : 'mt-6'"
                >
                    {{ originais?.length ? 'Abrir o link da receita' : 'Ver a receita original' }}
                </a>
            </div>
        </article>

        <FolhaDeLivros
            v-model:aberta="movendo"
            titulo="Mover para"
            explicacao="Quem participa do livro escolhido passa a ver a receita. Quem só participa do livro atual deixa de vê-la."
            :livros="livrosParaMover"
            :enviando="formMover.processing"
            :erro="formMover.errors.livro_id"
            @escolher="mover"
        />
        <FolhaDeLivros
            v-model:aberta="copiando"
            titulo="Copiar para"
            explicacao="A cópia fica no seu nome. Mudar ou apagar a original não muda a cópia."
            :livros="livros"
            :enviando="formCopiar.processing"
            :erro="formCopiar.errors.livro_id"
            @escolher="copiar"
        />
        <PaginasDaReceita
            v-if="paginas.length"
            v-model:aberta="vendoPaginas"
            :paginas="paginas"
            :receita="receita"
            :enviando="formConferir.processing"
            @conferi="conferir"
        />
        <PaginasDaReceita v-if="originais?.length" v-model:aberta="vendoOriginal" :paginas="originais" :receita="receita" so-a-foto />
        <FolhaTirarDoLivro v-if="pode.tirarDoLivro && receita.autor" v-model:aberta="tirando" :receita-id="receita.id" :autor="receita.autor" />
    </div>
</template>
