// Botão de tema claro/escuro. Qualquer botão com data-botao-tema funciona (pode ter mais de um na página)
const botoes = document.querySelectorAll('[data-botao-tema]');

function marcarBotoes() {
    const escuro = document.documentElement.classList.contains('dark');
    botoes.forEach((botao) => botao.setAttribute('aria-pressed', String(escuro)));
}

botoes.forEach((botao) => {
    botao.addEventListener('click', () => {
        const escuro = document.documentElement.classList.toggle('dark');
        localStorage.setItem('tema', escuro ? 'escuro' : 'claro');
        marcarBotoes();
        // Avisa quem desenha com cor própria (ex.: o canvas de pontos) que o tema mudou
        document.dispatchEvent(new CustomEvent('tema-mudou'));
    });
});

marcarBotoes();
