<script setup lang="ts">
// Tela que o menu Compartilhar do Android abre (passo 50): envia sozinha o que o sw.js guardou
// e mostra se deu certo. Quem lê o link ou a foto é a fila do servidor.
import { esquecerCompartilhado, exigirConfirmacao, lerCompartilhado, type Compartilhado } from '@/lib/compartilhado';
import { reduzirFoto } from '@/lib/reduzirFoto';
import { Head, Link, router } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, LoaderCircle } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';

const props = defineProps<{
    resultado: { situacao: 'recebida' | 'repetida'; livro: string } | null;
    /** Pode ter vindo de outro site: mostra o que chegou e espera um toque. */
    confirmar: boolean;
}>();

const situacao = ref<'enviando' | 'confirmar' | 'nada' | 'recusada' | 'sem-conexao'>('enviando');
const motivo = ref('');
/** O que foi lido do celular. É isto, e não o que estiver guardado depois, que se mostra e se envia. */
const chegada = shallowRef<Compartilhado | null>(null);

const enviar = async () => {
    situacao.value = 'enviando';
    const { envio, titulo, texto, link, fotos: originais } = chegada.value!;
    const fotos: File[] = [];
    for (const foto of originais) fotos.push(await reduzirFoto(foto));

    router.post(
        route('importacoes.store'),
        { envio, titulo, texto, link, fotos },
        {
            forceFormData: true,
            onSuccess: () => esquecerCompartilhado(),
            onError: (erros) => {
                situacao.value = 'recusada';
                motivo.value = Object.values(erros)[0];
                void esquecerCompartilhado();
            },
        },
    );
};

// Sem internet ou com o servidor fora do ar: o conteúdo continua guardado para tentar de novo.
const naoChegou = (evento: Event) => {
    evento.preventDefault();
    situacao.value = 'sem-conexao';
};
const pararDeOuvir = [router.on('exception', naoChegou), router.on('invalid', naoChegou)];
onBeforeUnmount(() => pararDeOuvir.forEach((parar) => parar()));

onMounted(async () => {
    if (props.resultado) return;

    chegada.value = await lerCompartilhado().catch(() => null);
    if (!chegada.value) {
        situacao.value = 'nada';
    } else if (props.confirmar || chegada.value.confirmar) {
        situacao.value = 'confirmar';
        await exigirConfirmacao();
    } else {
        enviar();
    }
});

const naoAdicionar = async () => {
    await esquecerCompartilhado();
    router.visit(route('receitas.index'));
};

const oQueChegou = computed(() => {
    const chegou = chegada.value;
    if (!chegou) return '';
    const inteiro = [chegou.link, chegou.texto, chegou.titulo].filter(Boolean).join(' ');
    const textos = inteiro.length > 300 ? `${inteiro.slice(0, 300)}… (continua)` : inteiro;
    const fotos = chegou.fotos.length === 1 ? '1 foto' : chegou.fotos.length ? `${chegou.fotos.length} fotos` : '';
    return [textos, fotos].filter(Boolean).join(' · ');
});

const destino = computed(() => (props.resultado?.livro === 'Meu livro' ? 'seu livro' : `livro ${props.resultado?.livro}`));

const tela = computed(() => {
    if (props.resultado?.situacao === 'recebida') {
        return { certo: true, titulo: 'Recebida!', texto: `Adicionando ao ${destino.value}. A receita aparece lá assim que for lida.` };
    }
    if (props.resultado) return { certo: true, titulo: 'Você já tem essa', texto: `Essa receita já está no ${destino.value}.` };
    if (situacao.value === 'confirmar') return { certo: false, titulo: 'Adicionar esta receita?', texto: oQueChegou.value };
    if (situacao.value === 'recusada') return { certo: false, titulo: 'Não deu para adicionar', texto: motivo.value };
    if (situacao.value === 'sem-conexao') {
        return {
            certo: false,
            titulo: 'Não consegui enviar',
            texto: 'Confira a internet e tente de novo. O que você compartilhou continua guardado aqui.',
        };
    }
    if (situacao.value === 'nada') {
        return { certo: false, titulo: 'Não recebi nada', texto: 'Volte ao app de onde você veio e compartilhe de novo com o Bom Bocado.' };
    }
    return null;
});
</script>

<template>
    <Head title="Adicionar receita" />

    <div class="min-h-svh bg-bb-fundo text-bb-texto">
        <main class="mx-auto flex min-h-svh w-full max-w-[520px] flex-col px-[18px] pb-[max(14px,env(safe-area-inset-bottom))] text-center">
            <div class="flex flex-1 flex-col items-center justify-center py-8" role="status">
                <template v-if="tela">
                    <component
                        :is="tela.certo ? CircleCheck : CircleAlert"
                        class="h-14 w-14"
                        :class="tela.certo ? 'text-green-600' : 'text-bb-texto-suave'"
                        aria-hidden="true"
                    />
                    <h1 class="mt-5 font-titulo text-[22px] tracking-tight">{{ tela.titulo }}</h1>
                    <p class="mt-3 max-w-[300px] break-words text-[15px] leading-snug text-bb-texto-suave">{{ tela.texto }}</p>
                </template>
                <template v-else>
                    <LoaderCircle class="h-10 w-10 animate-spin text-bb-texto-suave" aria-hidden="true" />
                    <p class="mt-5 text-[15px] text-bb-texto-suave">Enviando…</p>
                </template>
            </div>

            <div v-if="tela && !resultado && situacao === 'confirmar'" class="grid gap-3">
                <button
                    type="button"
                    class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto"
                    @click="enviar"
                >
                    Adicionar
                </button>
                <button
                    type="button"
                    class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-base font-bold"
                    @click="naoAdicionar"
                >
                    Não adicionar
                </button>
            </div>
            <div v-else-if="tela" class="grid gap-3">
                <button
                    v-if="!resultado && situacao === 'sem-conexao'"
                    type="button"
                    class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-botao text-base font-bold text-bb-botao-texto"
                    @click="enviar"
                >
                    Tentar de novo
                </button>
                <Link :href="route('receitas.index')" class="flex h-12 w-full items-center justify-center rounded-xl bg-bb-campo text-base font-bold">
                    Ver minhas receitas
                </Link>
            </div>
        </main>
    </div>
</template>
