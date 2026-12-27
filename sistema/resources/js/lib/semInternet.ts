// Diz às telas se há conexão e mostra o recado quando algo precisa dela (passo 68).
// "Sem internet" vale também para o servidor fora do ar: o que a pessoa pode fazer é o mesmo.
import type { Page, router } from '@inertiajs/core';
import { ref } from 'vue';

export const RECADO_GERAL = 'Sem internet. Tente de novo quando a conexão voltar.';
export const RECADO_DA_BUSCA = 'Sem internet. A busca volta com a conexão.';
export const RECADO_DA_ESTRELA = 'Sem internet. Não deu para favoritar.';

const TEMPO_DO_RECADO = 4000;
/** Entre uma pergunta e outra ao servidor, enquanto a conexão não volta. */
const INTERVALO = 5000;
const FORA_DO_AR = [502, 503, 504];

export const semInternet = ref(false);
export const recado = ref('');

let fimDoRecado: ReturnType<typeof setTimeout> | undefined;
export function avisar(texto = RECADO_GERAL) {
    clearTimeout(fimDoRecado);
    recado.value = texto;
    fimDoRecado = setTimeout(() => (recado.value = ''), TEMPO_DO_RECADO);
}

/** Sem internet, mostra o recado e responde que sim: quem chamou para por ali. */
export function barrado(texto = RECADO_GERAL): boolean {
    if (semInternet.value) avisar(texto);
    return semInternet.value;
}

/** `endereco`: página leve do servidor, que falha quando ele está fora do ar ou em manutenção. */
export function acompanhar(inertia: Pick<typeof router, 'on' | 'reload'>, endereco: () => string) {
    let pagina: Page | null = null;
    let proxima: ReturnType<typeof setTimeout> | undefined;
    let perguntando = false;

    function caiu() {
        if (semInternet.value) return;
        semInternet.value = true;
        marcar();
    }

    function marcar() {
        clearTimeout(proxima);
        proxima = setTimeout(perguntar, INTERVALO);
    }

    async function perguntar() {
        if (!semInternet.value || perguntando) return;
        // Escondido, espera a pessoa voltar para o app.
        if (document.visibilityState === 'hidden') return;

        perguntando = true;
        const status = await fetch(endereco(), { method: 'HEAD', cache: 'no-store', signal: AbortSignal.timeout(8000) }).then(
            (resposta) => resposta.status,
            () => null,
        );
        perguntando = false;

        if (status === null || FORA_DO_AR.includes(status)) return marcar();
        clearTimeout(proxima);
        semInternet.value = false;
        recado.value = '';
        // A tela veio do celular: troca pela do servidor. As outras ficam como estão, com o que foi digitado.
        if (pagina?.props.semConexao) inertia.reload();
    }

    window.addEventListener('offline', caiu);
    window.addEventListener('online', perguntar);
    document.addEventListener('visibilitychange', perguntar);
    if (!navigator.onLine) caiu();

    inertia.on('navigate', ({ detail }) => {
        pagina = detail.page;
        if (pagina.props.semConexao) caiu();
    });

    // A tela do Compartilhar já explica a falha e guarda o que chegou.
    const avisarDaFalha = () => {
        caiu();
        if (pagina?.component !== 'importacao/Compartilhar') avisar();
    };
    inertia.on('exception', (evento) => {
        const { code, config } = evento.detail.exception as Error & { code?: string; config?: { headers?: Record<string, unknown> } };
        if (code !== 'ERR_NETWORK') return;
        evento.preventDefault();
        // Só um pedaço da tela: é a pergunta de tempos em tempos, não um toque.
        if (config?.headers?.['X-Inertia-Partial-Data']) caiu();
        else avisarDaFalha();
    });
    inertia.on('invalid', (evento) => {
        if (!FORA_DO_AR.includes(evento.detail.response.status)) return;
        evento.preventDefault();
        avisarDaFalha();
    });
}
