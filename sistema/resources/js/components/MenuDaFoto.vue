<script setup lang="ts">
// Menu da foto do usuário (C-124, opção A de docs/prototipos/menu-bolinha.png).
// Adaptado da Biblioteca-Codigos: BIB-008 · menu-bolinha v1.0.0. Aqui a descrição fica sempre ao lado do ícone, porque no celular não há mouse.
import BolinhaUsuario from '@/components/BolinhaUsuario.vue';
import { veioDoMenu } from '@/lib/voltarDaConta';
import type { User } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { BookOpen, CircleHelp, LogOut, ShieldCheck, Trash2, UserPlus, UserRound, X } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';

const props = defineProps<{ usuario: User }>();

const opcoes = computed(() => [
    { texto: 'Minha conta', icone: UserRound, rota: 'conta' },
    { texto: 'Meus livros', icone: BookOpen, rota: 'livros.index' },
    { texto: 'Indicar alguém', icone: UserPlus, rota: 'conta.indicar' },
    { texto: 'Apagadas recentemente', icone: Trash2, rota: 'conta.apagadas' },
    { texto: 'Perguntas frequentes', icone: CircleHelp, rota: 'conta.perguntas' },
    ...(props.usuario.e_admin ? [{ texto: 'Administração', icone: ShieldCheck, rota: 'admin.painel' }] : []),
]);

const aberto = ref(false);
const bolinha = ref<HTMLButtonElement>();
const lista = ref<HTMLUListElement>();

// O CloseWatcher do Chrome faz o "voltar" do celular (e o Esc) fechar o menu, sem sair da lista.
type Vigia = { onclose: (() => void) | null; destroy(): void };
const CriarVigia = (window as unknown as { CloseWatcher?: new () => Vigia }).CloseWatcher;
let vigia: Vigia | undefined;

const itens = () => [...(lista.value?.querySelectorAll<HTMLElement>('.opcao') ?? [])];

function fechar() {
    aberto.value = false;
    vigia?.destroy();
    vigia = undefined;
}

function fecharPeloTeclado() {
    fechar();
    bolinha.value?.focus({ preventScroll: true });
}

async function alternar(evento: MouseEvent) {
    if (aberto.value) return fechar();
    aberto.value = true;
    if (CriarVigia) {
        vigia = new CriarVigia();
        vigia.onclose = fecharPeloTeclado;
    }
    // Pelo teclado, o clique vem com detail 0: o foco vai para a primeira opção.
    if (evento.detail === 0) {
        await nextTick();
        itens()[0]?.focus({ preventScroll: true });
    }
}

function teclar(evento: KeyboardEvent) {
    if (!aberto.value) return;
    if (evento.key === 'Escape' && !CriarVigia) return fecharPeloTeclado();
    const passo = { ArrowDown: 1, ArrowUp: -1 }[evento.key];
    if (!passo) return;
    evento.preventDefault();
    const todos = itens();
    const atual = todos.indexOf(document.activeElement as HTMLElement);
    todos[(atual + passo + todos.length) % todos.length]?.focus();
}

function escolher() {
    veioDoMenu.value = true;
    fechar();
}

function sair() {
    fechar();
    router.post(route('logout'));
}

onBeforeUnmount(fechar);
</script>

<template>
    <div class="veu" :class="{ aberto }" aria-hidden="true" @click="fechar"></div>
    <nav class="menu -mr-1" :class="{ aberto }" :style="{ '--altura': `${(opcoes.length + 1) * 48 + 17}px` }" aria-label="Menu" @keydown="teclar">
        <div class="barra" aria-hidden="true"></div>
        <button
            ref="bolinha"
            type="button"
            class="bolinha"
            :aria-label="aberto ? 'Fechar menu' : 'Abrir menu'"
            :aria-expanded="aberto"
            aria-controls="menu-da-foto"
            @click="alternar"
        >
            <BolinhaUsuario :id="usuario.id" :nome="usuario.name" :foto="usuario.foto" class="foto h-[38px] w-[38px] text-[15px]" />
            <span class="x"><X class="h-5 w-5" /></span>
        </button>
        <ul id="menu-da-foto" ref="lista" :inert="!aberto">
            <li v-for="(opcao, i) in opcoes" :key="opcao.rota" :style="{ '--ordem': i }">
                <Link :href="route(opcao.rota)" class="opcao" @click="escolher">
                    <span class="etiqueta">{{ opcao.texto }}</span>
                    <component :is="opcao.icone" class="icone" />
                </Link>
            </li>
            <li class="divisoria" :style="{ '--ordem': opcoes.length }">
                <button type="button" class="opcao" @click="sair">
                    <span class="etiqueta">Sair</span>
                    <LogOut class="icone" />
                </button>
            </li>
        </ul>
    </nav>
</template>

<style scoped>
.veu {
    position: fixed;
    inset: 0;
    z-index: 50;
    background: rgb(0 0 0 / 0.28);
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.25s;
}
.dark .veu {
    background: rgb(0 0 0 / 0.5);
}
.veu.aberto {
    opacity: 1;
    pointer-events: auto;
}

/* A barra passa 6px da bolinha de cada lado. Quem cresce é só o vidro: as etiquetas ficam fora dele e não podem ser cortadas. */
.menu {
    --curva: cubic-bezier(0.22, 1, 0.36, 1);
    position: relative;
    width: 44px;
    height: 44px;
}
.menu.aberto {
    z-index: 60;
}
.barra {
    position: absolute;
    top: -6px;
    right: -6px;
    width: 56px;
    height: 56px;
    border: 1px solid color-mix(in srgb, var(--bb-texto) 14%, transparent);
    border-radius: 28px;
    background: color-mix(in srgb, var(--bb-fundo) 82%, transparent);
    backdrop-filter: blur(22px) saturate(150%);
    box-shadow: 0 24px 60px rgb(0 0 0 / 0.3);
    opacity: 0;
    transition:
        height 0.5s var(--curva),
        opacity 0.25s;
}
.aberto .barra {
    height: calc(56px + var(--altura));
    opacity: 1;
}

.bolinha {
    position: relative;
    display: grid;
    width: 44px;
    height: 44px;
    place-items: center;
    border-radius: 50%;
}
.foto,
.x {
    grid-area: 1 / 1;
    transition:
        transform 0.45s var(--curva),
        opacity 0.3s;
}
.x {
    display: grid;
    width: 44px;
    height: 44px;
    place-items: center;
    border-radius: 50%;
    background: color-mix(in srgb, var(--bb-texto) 10%, transparent);
    opacity: 0;
    transform: rotate(-90deg) scale(0.6);
}
.aberto .foto {
    opacity: 0;
    transform: rotate(90deg) scale(0.6);
}
.aberto .x {
    opacity: 1;
    transform: none;
}

ul {
    position: absolute;
    top: 50px;
    right: -6px;
    width: max-content;
    visibility: hidden;
    pointer-events: none;
}
.aberto ul {
    visibility: visible;
}
li {
    display: flex;
    justify-content: flex-end;
    opacity: 0;
    transform: translateY(-8px) scale(0.92);
    transform-origin: right;
}
.aberto li {
    opacity: 1;
    transform: none;
    transition:
        opacity 0.3s,
        transform 0.4s var(--curva);
    transition-delay: calc(var(--ordem) * 28ms + 60ms);
}
.divisoria {
    position: relative;
    margin-top: 11px;
}
.divisoria::before {
    position: absolute;
    top: -6px;
    right: 14px;
    width: 28px;
    height: 1px;
    background: color-mix(in srgb, var(--bb-texto) 20%, transparent);
    content: '';
}
.opcao {
    display: flex;
    height: 48px;
    align-items: center;
    pointer-events: auto;
    -webkit-tap-highlight-color: transparent;
}
.opcao:active {
    transform: scale(0.96);
}
.etiqueta {
    margin-right: 10px;
    padding: 8px 12px;
    border-radius: 11px;
    background: var(--bb-texto);
    box-shadow: 0 6px 18px rgb(0 0 0 / 0.25);
    color: var(--bb-fundo);
    font-size: 14px;
    font-weight: 700;
    white-space: nowrap;
}
.icone {
    width: 20px;
    height: 20px;
    margin: 0 18px;
}
.bolinha:focus-visible,
.opcao:focus-visible {
    outline: 2px solid var(--bb-laranja);
    outline-offset: 2px;
    border-radius: 24px;
}

@media (prefers-reduced-motion: reduce) {
    .veu,
    .menu * {
        transition: none !important;
    }
}
</style>
