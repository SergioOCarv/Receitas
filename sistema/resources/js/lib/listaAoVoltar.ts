// O "voltar" do celular remonta a lista com o que ficou no histórico, sem perguntar ao servidor (C-115).
// Aqui ela é atualizada no lugar, com todas as páginas que o "Ver mais" já tinha trazido.
import type { router } from '@inertiajs/core';
import { semInternet } from './semInternet.ts';

const LISTA = 'receitas/Lista';

export function atualizarListaAoVoltar(inertia: Pick<typeof router, 'on' | 'reload'>) {
    let peloHistorico = false;
    let naLista = false;
    /** Envios (a estrela, por exemplo) ainda sem resposta. */
    let enviando = 0;
    let cancelar: (() => void) | null = null;

    function atualizar() {
        if (semInternet.value) return;
        inertia.reload({
            // Os avisos ficam de fora: aparecem uma vez só.
            only: ['receitas', 'proxima', 'chips', 'livros', 'lendo'],
            reset: ['receitas'], // troca a lista, em vez de emendar no fim
            headers: { 'X-Lista-Inteira': '1' },
            onCancelToken: (pedido) => (cancelar = pedido.cancel),
            onFinish: () => (cancelar = null),
        });
    }

    window.addEventListener('popstate', () => (peloHistorico = true));

    inertia.on('navigate', ({ detail: { page } }) => {
        const voltou = peloHistorico;
        peloHistorico = false;
        naLista = voltou && page.component === LISTA && !page.props.semConexao;
        if (naLista) atualizar();
    });

    // Quem filtra, abre uma receita ou pede mais antes da resposta não pode ser atropelado por ela.
    inertia.on('before', ({ detail: { visit } }) => {
        if (visit.only.join() === 'lendo') return; // a pergunta de tempos em tempos
        cancelar?.();
        cancelar = null;
    });

    // Quem voltou antes de o envio terminar: a lista pode ter vindo sem ele.
    inertia.on('start', ({ detail: { visit } }) => {
        if (visit.method !== 'get') enviando++;
    });
    inertia.on('finish', ({ detail: { visit } }) => {
        if (visit.method === 'get' || !enviando) return;
        enviando--;
        if (naLista) atualizar();
    });
}
