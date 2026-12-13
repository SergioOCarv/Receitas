import { onMounted, onUnmounted } from 'vue';

/**
 * Impede a tela do celular de apagar enquanto o componente estiver aberto.
 *
 * O Android solta a trava ao trocar de app, por isso ela é pedida de novo quando a página volta a
 * ficar visível. Sem suporte ou com recusa (economia de bateria), a tela segue o normal do celular.
 */
export function useTelaLigada() {
    let trava: WakeLockSentinel | null = null;
    let pedindo = false;
    let aberta = false;

    async function pedir() {
        if (pedindo || (trava && !trava.released) || document.visibilityState !== 'visible') return;
        pedindo = true;
        try {
            const nova = await navigator.wakeLock?.request('screen');
            // O pedido pode responder depois de a tela já ter sido fechada.
            if (aberta) trava = nova ?? null;
            else await nova?.release();
        } catch {
            // Recusa: não há o que avisar.
        } finally {
            pedindo = false;
        }
    }

    onMounted(() => {
        aberta = true;
        document.addEventListener('visibilitychange', pedir);
        pedir();
    });

    onUnmounted(() => {
        aberta = false;
        document.removeEventListener('visibilitychange', pedir);
        trava?.release().catch(() => {});
        trava = null;
    });
}
