// Último endereço da lista, com a busca e os filtros: é para lá que a seta da receita volta.
// Vale enquanto o app está aberto; depois de recarregar a página, volta para a lista inteira.
import { ref } from 'vue';

export const enderecoDaLista = ref<string | null>(null);
