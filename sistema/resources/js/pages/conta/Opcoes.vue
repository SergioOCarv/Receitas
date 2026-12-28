<script setup lang="ts">
// Opções do usuário (passo 24). Os itens das próximas etapas entram quando existirem.
import BolinhaUsuario from '@/components/BolinhaUsuario.vue';
import InputError from '@/components/InputError.vue';
import FolhaDeLivros from '@/components/livros/FolhaDeLivros.vue';
import { veioDoMenu } from '@/lib/voltarDaConta';
import type { LivroDaLista } from '@/types/receitas';
import type { SharedData } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { BookMarked, BookOpen, Camera, ChevronLeft, ChevronRight, CircleHelp, KeyRound, LoaderCircle, LogOut, ShieldCheck, Trash2, UserPlus, UserX } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    status?: string;
    livros: LivroDaLista[];
    livroPadrao: number | null;
}>();

// Daqui em diante, a seta das telas abertas por esta volta para cá.
veioDoMenu.value = false;

const usuario = computed(() => usePage<SharedData>().props.auth.user);

const form = useForm({ name: usuario.value.name });

const salvar = () => {
    form.patch(route('conta.nome'), {
        preserveScroll: true,
        // O servidor tira os espaços das pontas: o campo passa a mostrar o nome gravado.
        onSuccess: () => {
            form.defaults({ name: usuario.value.name });
            form.reset();
        },
    });
};

// Foto: escolher o arquivo já envia. O mesmo limite do servidor é conferido antes de subir.
const LIMITE_DA_FOTO = 15 * 1024 * 1024;
const formFoto = useForm<{ foto: File | null }>({ foto: null });

const escolherFoto = (evento: Event) => {
    const campoDeArquivo = evento.target as HTMLInputElement;
    const arquivo = campoDeArquivo.files?.[0];
    campoDeArquivo.value = ''; // permite escolher o mesmo arquivo de novo
    if (!arquivo) return;

    formFoto.clearErrors();
    if (arquivo.size > LIMITE_DA_FOTO) {
        formFoto.setError('foto', 'A foto pode ter no máximo 15 MB.');
        return;
    }

    formFoto.foto = arquivo;
    formFoto.post(route('conta.foto'), { preserveScroll: true, onFinish: () => formFoto.reset() });
};

const removerFoto = () => {
    formFoto.clearErrors();
    formFoto.delete(route('conta.foto.tirar'), { preserveScroll: true });
};

// Livro padrão: tocar num livro da folha já grava.
const escolhendoPadrao = ref(false);
const nomeDoPadrao = computed(() => props.livros.find((livro) => livro.id === props.livroPadrao)?.nome);
const formPadrao = useForm({ livro_id: null as number | null });

const escolherPadrao = (livro: number | null) => {
    if (livro === props.livroPadrao) {
        escolhendoPadrao.value = false;
        return;
    }
    formPadrao.livro_id = livro;
    formPadrao.patch(route('conta.livro-padrao'), { onSuccess: () => (escolhendoPadrao.value = false) });
};

const saindo = ref(false);

const sair = () => {
    saindo.value = true;
    router.post(route('logout'), {}, { onFinish: () => (saindo.value = false) });
};

const campo =
    'block h-12 w-full rounded-xl bg-bb-campo px-4 text-base text-bb-texto outline-none placeholder:text-bb-texto-suave focus:ring-2 focus:ring-bb-laranja';
const item = 'flex min-h-14 w-full items-center gap-3 border-b border-bb-divisoria text-left text-base font-bold';
</script>

<template>
    <Head title="Minha conta" />

    <!-- Sem o usuário (logo depois de "Sair"), não há o que mostrar. -->
    <div v-if="usuario" class="min-h-svh bg-bb-fundo text-bb-texto">
        <div class="mx-auto w-full max-w-[520px] px-[18px] pb-10">
            <header class="flex items-center gap-1 py-3">
                <Link :href="route('receitas.index')" class="-ml-2 grid h-11 w-11 place-items-center rounded-full" aria-label="Voltar">
                    <ChevronLeft class="h-6 w-6" />
                </Link>
                <h1 class="font-titulo text-[22px] tracking-tight">Minha conta</h1>
            </header>

            <div class="mb-6 mt-2 flex flex-col items-center gap-2.5 text-center">
                <BolinhaUsuario :id="usuario.id" :nome="usuario.name" :foto="usuario.foto" class="h-[88px] w-[88px] text-[34px]" />
                <span class="break-all text-[15px] text-bb-texto-suave">{{ usuario.email }}</span>

                <div class="flex flex-wrap items-center justify-center gap-2">
                    <!-- No celular, o seletor oferece a câmera ou a galeria. -->
                    <label
                        class="flex h-11 cursor-pointer items-center gap-2 rounded-xl bg-bb-campo px-4 text-sm font-bold focus-within:ring-2 focus-within:ring-bb-laranja"
                        :class="{ 'pointer-events-none opacity-60': formFoto.processing }"
                    >
                        <LoaderCircle v-if="formFoto.processing" class="h-4 w-4 animate-spin" />
                        <Camera v-else class="h-4 w-4" />
                        {{ usuario.foto ? 'Trocar foto' : 'Pôr uma foto' }}
                        <input type="file" accept="image/*" class="sr-only" :disabled="formFoto.processing" @change="escolherFoto" />
                    </label>
                    <button
                        v-if="usuario.foto"
                        type="button"
                        :disabled="formFoto.processing"
                        @click="removerFoto"
                        class="h-11 rounded-xl px-3 text-sm font-bold text-bb-texto-suave underline underline-offset-4 disabled:opacity-60"
                    >
                        Remover foto
                    </button>
                </div>
                <InputError :message="formFoto.errors.foto" />
            </div>

            <p v-if="status" role="status" class="mb-4 rounded-xl bg-bb-campo px-4 py-3 text-[15px] font-medium">{{ status }}</p>

            <form @submit.prevent="salvar" class="grid gap-2">
                <label for="name" class="text-sm font-bold">Nome</label>
                <div class="flex gap-2">
                    <input id="name" v-model="form.name" type="text" required maxlength="80" autocomplete="name" :class="campo" />
                    <button
                        type="submit"
                        :disabled="form.processing || !form.isDirty"
                        class="flex h-12 shrink-0 items-center gap-2 rounded-xl bg-bb-botao px-4 text-sm font-bold text-bb-botao-texto disabled:opacity-40"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        Salvar
                    </button>
                </div>
                <InputError :message="form.errors.name" />
            </form>

            <nav class="mt-8 border-t border-bb-divisoria">
                <Link v-if="usuario.e_admin" :href="route('admin.painel')" :class="item">
                    <ShieldCheck class="h-5 w-5" />
                    <span class="flex-1">Administração</span>
                    <ChevronRight class="h-5 w-5 text-bb-texto-suave" />
                </Link>
                <Link :href="route('livros.index')" :class="item">
                    <BookOpen class="h-5 w-5" />
                    <span class="flex-1">Meus livros</span>
                    <ChevronRight class="h-5 w-5 text-bb-texto-suave" />
                </Link>
                <!-- Com um livro só, não há o que escolher. -->
                <button v-if="livros.length > 1" type="button" :class="item" aria-haspopup="dialog" @click="escolhendoPadrao = true">
                    <BookMarked class="h-5 w-5 flex-none" />
                    <span class="flex-none">Livro padrão</span>
                    <span class="min-w-0 flex-1 truncate text-right text-[15px] font-medium text-bb-texto-suave">{{ nomeDoPadrao }}</span>
                    <ChevronRight class="h-5 w-5 flex-none text-bb-texto-suave" />
                </button>
                <Link :href="route('conta.indicar')" :class="item">
                    <UserPlus class="h-5 w-5" />
                    <span class="flex-1">Indicar alguém</span>
                    <ChevronRight class="h-5 w-5 text-bb-texto-suave" />
                </Link>
                <Link :href="route('conta.senha')" :class="item">
                    <KeyRound class="h-5 w-5" />
                    <span class="flex-1">Mudar a senha</span>
                    <ChevronRight class="h-5 w-5 text-bb-texto-suave" />
                </Link>
                <Link :href="route('conta.apagadas')" :class="item">
                    <Trash2 class="h-5 w-5" />
                    <span class="flex-1">Apagadas recentemente</span>
                    <ChevronRight class="h-5 w-5 text-bb-texto-suave" />
                </Link>
                <Link :href="route('conta.perguntas')" :class="item">
                    <CircleHelp class="h-5 w-5" />
                    <span class="flex-1">Perguntas frequentes</span>
                    <ChevronRight class="h-5 w-5 text-bb-texto-suave" />
                </Link>
                <Link :href="route('conta.confirmar-excluir')" :class="[item, 'text-red-600 dark:text-red-400']">
                    <UserX class="h-5 w-5" />
                    <span class="flex-1">Excluir minha conta</span>
                    <ChevronRight class="h-5 w-5" />
                </Link>
                <button type="button" :disabled="saindo" @click="sair" :class="[item, 'disabled:opacity-60']">
                    <LogOut class="h-5 w-5" />
                    <span class="flex-1">Sair</span>
                </button>
            </nav>
        </div>

        <FolhaDeLivros
            v-model:aberta="escolhendoPadrao"
            titulo="Livro padrão"
            explicacao="Para onde vão as receitas que você cria e as que chegam pelo Compartilhar."
            :livros="livros"
            :escolhido="livroPadrao"
            :enviando="formPadrao.processing"
            :erro="formPadrao.errors.livro_id"
            @escolher="escolherPadrao"
        />
    </div>
</template>
