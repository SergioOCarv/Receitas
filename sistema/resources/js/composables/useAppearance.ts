// Tema claro ou escuro: sempre o do celular (design, seção 9). A tela de aparência do kit
// saiu no passo 18, então não há mais escolha guardada no aparelho.

const consulta = window.matchMedia('(prefers-color-scheme: dark)');

function aplicarTemaDoCelular() {
    document.documentElement.classList.toggle('dark', consulta.matches);
}

export function initializeTheme() {
    // Escolha antiga da tela de aparência do kit, se alguém chegou a usar.
    localStorage.removeItem('appearance');

    aplicarTemaDoCelular();
    consulta.addEventListener('change', aplicarTemaDoCelular);
}
