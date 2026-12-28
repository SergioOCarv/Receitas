// As telas do menu da foto também se abrem por "Minha conta": a seta de cada uma volta para onde a pessoa estava.
// Vale enquanto o app está aberto; depois de recarregar a página, volta para "Minha conta".
import { ref } from 'vue';
import { enderecoDaLista } from './enderecoDaLista.ts';

/** Ligado pelo menu da foto; desligado ao abrir "Minha conta". */
export const veioDoMenu = ref(false);

export const voltarDaConta = () => (veioDoMenu.value ? (enderecoDaLista.value ?? route('receitas.index')) : route('conta'));
