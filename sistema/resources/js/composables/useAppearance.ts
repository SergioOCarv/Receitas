// Tema claro ou escuro (C-113). Sem escolha, é o do celular. O botão do alto guarda a escolha neste aparelho;
// quando ela é igual ao tema do celular, sai a escolha e o app volta a segui-lo.
// O script do <head> (app.blade.php) aplica a mesma regra antes da primeira pintura: mudou aqui, mude lá.
import { ref } from 'vue';

export type Tema = 'claro' | 'escuro';

const CHAVE = 'bb-tema';
/** Cor da barra do celular em cada tema: o --bb-fundo do tema.css. */
const BARRA: Record<Tema, string> = { claro: '#FFFFFF', escuro: '#17171B' };

export const tema = ref<Tema>('claro');

const consulta = () => window.matchMedia('(prefers-color-scheme: dark)');
const doCelular = (): Tema => (consulta().matches ? 'escuro' : 'claro');

// O navegador pode recusar o armazenamento: aí vale só enquanto o app está aberto.
function escolhido(): Tema | null {
    try {
        const guardado = localStorage.getItem(CHAVE);
        return guardado === 'claro' || guardado === 'escuro' ? guardado : null;
    } catch {
        return null;
    }
}

function guardar(escolha: Tema | null) {
    try {
        if (escolha) localStorage.setItem(CHAVE, escolha);
        else localStorage.removeItem(CHAVE);
    } catch {
        // Segue sem guardar.
    }
}

function aplicar(novo: Tema) {
    tema.value = novo;
    document.documentElement.classList.toggle('dark', novo === 'escuro');
    document.querySelectorAll('meta[name="theme-color"]').forEach((meta) => meta.setAttribute('content', BARRA[novo]));
}

export function trocarTema() {
    const novo: Tema = tema.value === 'escuro' ? 'claro' : 'escuro';
    guardar(novo === doCelular() ? null : novo);
    aplicar(novo);
}

export function initializeTheme() {
    aplicar(escolhido() ?? doCelular());
    consulta().addEventListener('change', () => aplicar(escolhido() ?? doCelular()));
}
