import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import FaixaSemInternet from './components/FaixaSemInternet.vue';
import RecadoSemInternet from './components/RecadoSemInternet.vue';
import { initializeTheme } from './composables/useAppearance';
import { atualizarListaAoVoltar } from './lib/listaAoVoltar';
import { aoAbrirTela } from './lib/receitasGuardadas';
import { acompanhar } from './lib/semInternet';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

// Na produção o build roda sem o .env (ele fica nos segredos): o nome fixo evita cair em "Laravel".
const appName = import.meta.env.VITE_APP_NAME || 'Bom Bocado';

// As receitas guardadas no celular (passo 67) acompanham quem está na conta.
router.on('navigate', (evento) => aoAbrirTela(evento.detail.page));
// Faixa e recados de "Sem internet" (passo 68), em todas as telas.
acompanhar(router, () => route('sem-conexao'));
// O "voltar" do celular traz a lista em dia (C-115).
atualizarListaAoVoltar(router);

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => [h(FaixaSemInternet), h(App, props), h(RecadoSemInternet)] })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
