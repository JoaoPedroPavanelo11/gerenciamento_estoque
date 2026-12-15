// Interações da página inicial. Cada bloco só roda se o elemento existir na página.
const poucoMovimento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---------------------------------------------------------------------------
// Barra do topo: ganha fundo depois que a página rola um pouco
// ---------------------------------------------------------------------------
const topo = document.querySelector('[data-topo]');

if (topo) {
    const atualizarTopo = () => {
        const rolou = window.scrollY > 24;
        topo.classList.toggle('bg-fundo/85', rolou);
        topo.classList.toggle('backdrop-blur-md', rolou);
        topo.classList.toggle('border-b', rolou);
        topo.classList.toggle('border-linha', rolou);
    };

    window.addEventListener('scroll', atualizarTopo, { passive: true });
    atualizarTopo();
}

// ---------------------------------------------------------------------------
// Palavra do título que se apaga e se escreve de novo (duas voltas e para)
// ---------------------------------------------------------------------------
const palavra = document.querySelector('[data-digita]');
const cursor = document.querySelector('[data-cursor]');

if (palavra && !poucoMovimento) {
    const palavras = palavra.dataset.digita.split('|');
    const esperar = (ms) => new Promise((pronto) => setTimeout(pronto, ms));

    (async () => {
        await esperar(2200);

        for (let i = 1; i < palavras.length; i++) {
            // apaga letra por letra
            while (palavra.textContent.length > 0) {
                palavra.textContent = palavra.textContent.slice(0, -1);
                await esperar(55);
            }
            await esperar(250);

            // escreve a próxima
            for (const letra of palavras[i]) {
                palavra.textContent += letra;
                await esperar(85);
            }
            await esperar(2000);
        }

        cursor?.remove();
    })();
} else {
    cursor?.remove();
}

// ---------------------------------------------------------------------------
// Simulador de movimentação (tudo local, nada vai para o servidor)
// ---------------------------------------------------------------------------
const simulador = document.querySelector('[data-simulador]');

if (simulador) {
    const MINIMO = 10;
    const ESCALA = 30; // a barra fica cheia com 30 unidades

    const MOTIVOS = {
        entrada: ['Compra / reposição', 'Devolução de cliente'],
        saida: ['Venda', 'Perda / avaria', 'Uso interno', 'Devolução ao fornecedor'],
    };

    const SITUACOES = {
        em_estoque: { texto: 'Em estoque', cor: 'var(--c-ok)' },
        baixo: { texto: 'Estoque baixo', cor: 'var(--c-baixo)' },
        esgotado: { texto: 'Esgotado', cor: 'var(--c-esgotado)' },
    };

    const form = simulador.querySelector('[data-form-simulador]');
    const campoMotivo = simulador.querySelector('[data-motivo]');
    const numero = simulador.querySelector('[data-quantidade]');
    const etiqueta = simulador.querySelector('[data-situacao]');
    const barra = simulador.querySelector('[data-barra]');
    const erro = simulador.querySelector('[data-erro]');
    const lista = simulador.querySelector('[data-lista]');

    let quantidade = 14;

    // Mesma regra do Produto::situacao() no PHP
    const situacao = (qtd) => (qtd <= 0 ? 'esgotado' : qtd < MINIMO ? 'baixo' : 'em_estoque');

    function preencherMotivos() {
        const tipo = form.tipo.value;
        campoMotivo.innerHTML = MOTIVOS[tipo].map((motivo) => `<option>${motivo}</option>`).join('');
    }

    function desenhar() {
        const atual = SITUACOES[situacao(quantidade)];
        etiqueta.textContent = atual.texto;
        etiqueta.style.color = atual.cor;
        etiqueta.style.backgroundColor = `color-mix(in srgb, ${atual.cor} 14%, transparent)`;
        barra.style.width = `${Math.min(quantidade / ESCALA, 1) * 100}%`;
        barra.style.backgroundColor = atual.cor;
    }

    // O número "rola" até o valor novo
    function contarAte(destino) {
        const inicio = Number(numero.textContent);
        if (poucoMovimento || inicio === destino) {
            numero.textContent = destino;
            return;
        }

        const duracao = 450;
        const comeco = performance.now();

        const passo = (agora) => {
            const t = Math.min((agora - comeco) / duracao, 1);
            const suave = 1 - (1 - t) ** 3;
            numero.textContent = Math.round(inicio + (destino - inicio) * suave);
            if (t < 1) requestAnimationFrame(passo);
        };

        requestAnimationFrame(passo);
    }

    function registrarNaLista(tipo, motivo, qtd) {
        const item = document.createElement('li');
        item.className = 'flex items-center justify-between gap-3 py-3';

        const texto = document.createElement('span');
        texto.textContent = motivo;

        const valor = document.createElement('span');
        valor.className = 'font-medium tabular-nums';
        valor.style.color = tipo === 'entrada' ? 'var(--c-ok)' : 'var(--c-esgotado)';
        valor.textContent = `${tipo === 'entrada' ? '+' : '−'}${qtd} un.`;

        item.append(texto, valor);
        lista.prepend(item);

        // mantém só as 3 últimas
        while (lista.children.length > 3) lista.lastElementChild.remove();
    }

    form.addEventListener('change', (evento) => {
        if (evento.target.name === 'tipo') preencherMotivos();
        erro.textContent = '';
    });

    form.addEventListener('submit', (evento) => {
        evento.preventDefault();

        const tipo = form.tipo.value;
        const qtd = Number(form.quantidade.value);

        if (!Number.isInteger(qtd) || qtd < 1 || qtd > 99) {
            erro.textContent = 'Informe uma quantidade de 1 a 99.';
            return;
        }

        // O sistema de verdade também não deixa sair mais do que tem
        if (tipo === 'saida' && qtd > quantidade) {
            erro.textContent = `Saída maior que o estoque: só há ${quantidade} un.`;
            return;
        }

        erro.textContent = '';
        quantidade += tipo === 'entrada' ? qtd : -qtd;
        contarAte(quantidade);
        desenhar();
        registrarNaLista(tipo, campoMotivo.value, qtd);
    });

    preencherMotivos();
    desenhar();
}

// ---------------------------------------------------------------------------
// Campo de pontos: uma onda de pontos que cresce perto do mouse
// ---------------------------------------------------------------------------
const canvas = document.querySelector('[data-pontos]');

if (canvas) {
    const ctx = canvas.getContext('2d');
    const ESPACO = 22;
    let largura = 0;
    let altura = 0;
    let cor = '#171717';
    let mouse = { x: -9999, y: -9999 };
    let visivel = false;
    let quadro = null;
    let textos = []; // caixas dos textos da seção, onde os pontos ficam pequenos

    const lerCor = () => {
        cor = getComputedStyle(document.documentElement).getPropertyValue('--c-tinta').trim() || '#171717';
    };

    function medir() {
        const escala = Math.min(window.devicePixelRatio || 1, 2);
        largura = canvas.clientWidth;
        altura = canvas.clientHeight;
        canvas.width = largura * escala;
        canvas.height = altura * escala;
        ctx.setTransform(escala, 0, 0, escala, 0, 0);

        const base = canvas.getBoundingClientRect();
        textos = [...canvas.parentElement.querySelectorAll('h2, dl')].map((el) => {
            const r = el.getBoundingClientRect();
            return { x1: r.left - base.left, y1: r.top - base.top, x2: r.right - base.left, y2: r.bottom - base.top };
        });
    }

    // 0 em cima de um texto, sobe até 1 a 90px de distância dele
    function longeDoTexto(x, y) {
        let menor = Infinity;
        for (const t of textos) {
            const dx = Math.max(t.x1 - x, 0, x - t.x2);
            const dy = Math.max(t.y1 - y, 0, y - t.y2);
            menor = Math.min(menor, Math.hypot(dx, dy));
        }
        return Math.min(menor / 90, 1);
    }

    function desenharPontos(tempo) {
        ctx.clearRect(0, 0, largura, altura);
        ctx.fillStyle = cor;

        const cx = largura / 2;
        const cy = altura / 2;
        const raioMax = Math.max(largura, altura) * 0.55;

        for (let x = ESPACO / 2; x < largura; x += ESPACO) {
            for (let y = ESPACO / 2; y < altura; y += ESPACO) {
                // onda diagonal que anda devagar
                const onda = Math.sin(x * 0.012 + y * 0.008 - tempo * 0.0006) * 0.5 + 0.5;
                // some nas bordas e no centro (onde fica o texto)
                const dc = Math.hypot(x - cx, y - cy) / raioMax;
                const anel = Math.max(0, Math.sin(Math.min(dc, 1) * Math.PI)) * (dc > 0.28 ? 1 : dc / 0.28);
                // atrás dos textos os pontos ficam pequenos, para não brigar com a leitura
                const livre = longeDoTexto(x, y);
                // cresce perto do mouse
                const dm = Math.hypot(x - mouse.x, y - mouse.y);
                const perto = Math.max(0, 1 - dm / 180) * livre;

                const r = 0.4 + onda * anel * livre * 2.6 + perto * 3.2;
                if (r < 0.5) continue;

                ctx.globalAlpha = Math.min(0.18 + anel * 0.5 + perto * 0.6, 0.85);
                ctx.beginPath();
                ctx.arc(x, y, r, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        ctx.globalAlpha = 1;
    }

    function animar(tempo) {
        desenharPontos(tempo);
        quadro = visivel && !poucoMovimento ? requestAnimationFrame(animar) : null;
    }

    // Só anima quando a seção está na tela
    new IntersectionObserver(([entrada]) => {
        visivel = entrada.isIntersecting;
        if (visivel && !quadro) quadro = requestAnimationFrame(animar);
    }).observe(canvas);

    canvas.parentElement.addEventListener('pointermove', (evento) => {
        const caixa = canvas.getBoundingClientRect();
        mouse = { x: evento.clientX - caixa.left, y: evento.clientY - caixa.top };
        if (poucoMovimento) desenharPontos(0);
    });

    canvas.parentElement.addEventListener('pointerleave', () => {
        mouse = { x: -9999, y: -9999 };
    });

    window.addEventListener('resize', () => {
        medir();
        desenharPontos(0);
    });

    document.addEventListener('tema-mudou', () => {
        lerCor();
        desenharPontos(performance.now());
    });

    lerCor();
    medir();
    desenharPontos(0);
}
