const painel = document.getElementById('assistente');

if (painel) {
    const CONVERSA = 'assistente.conversa';
    const ABERTO = 'assistente.aberto';
    const BOAS_VINDAS = 'Oi! Eu registro entradas, saídas e ajustes, e cadastro ou excluo produtos. Digite "ajuda" para ver os comandos.';

    const botaoAbrir = document.getElementById('abrir-assistente');
    const lista = painel.querySelector('[data-mensagens]');
    const formulario = painel.querySelector('[data-formulario]');
    const campo = formulario.querySelector('input');

    let conversa = JSON.parse(sessionStorage.getItem(CONVERSA) ?? '[]');
    let ocupado = false;

    function abrir() {
        painel.hidden = false;
        botaoAbrir.hidden = true;
        botaoAbrir.setAttribute('aria-expanded', 'true');
        sessionStorage.setItem(ABERTO, '1');
        lista.scrollTop = lista.scrollHeight;
        campo.focus();
    }

    function fechar() {
        painel.hidden = true;
        botaoAbrir.hidden = false;
        botaoAbrir.setAttribute('aria-expanded', 'false');
        sessionStorage.removeItem(ABERTO);
    }

    function balao(texto, { doUsuario = false, erro = false } = {}) {
        const elemento = document.createElement('div');
        elemento.className = doUsuario
            ? 'ml-auto max-w-[85%] whitespace-pre-line rounded-2xl bg-marca px-4 py-2.5 text-sm text-sobre-marca'
            : 'mr-auto max-w-[85%] whitespace-pre-line rounded-2xl bg-fundo px-4 py-2.5 text-sm' + (erro ? ' text-esgotado' : '');
        elemento.textContent = texto;

        return elemento;
    }

    function botoesDeConfirmacao() {
        const grupo = document.createElement('div');
        grupo.className = 'mr-auto flex gap-2';

        const confirmar = document.createElement('button');
        confirmar.type = 'button';
        confirmar.className = 'botao botao-p';
        confirmar.textContent = 'Confirmar';
        confirmar.addEventListener('click', () => responderProposta('/assistente/confirmar', 'Confirmar'));

        const cancelar = document.createElement('button');
        cancelar.type = 'button';
        cancelar.className = 'botao-contorno botao-p';
        cancelar.textContent = 'Cancelar';
        cancelar.addEventListener('click', () => responderProposta('/assistente/cancelar', 'Cancelar'));

        grupo.append(confirmar, cancelar);

        return grupo;
    }

    function desenhar() {
        const elementos = [balao(BOAS_VINDAS)];

        conversa.forEach((mensagem) => {
            elementos.push(balao(mensagem.texto, mensagem));
        });

        // Os botões só aparecem na última proposta, enquanto ela espera resposta
        if (conversa.at(-1)?.aguardaConfirmacao) {
            elementos.push(botoesDeConfirmacao());
        }

        lista.replaceChildren(...elementos);
        lista.scrollTop = lista.scrollHeight;
    }

    function adicionar(mensagem) {
        conversa.push(mensagem);
        sessionStorage.setItem(CONVERSA, JSON.stringify(conversa));
        desenhar();
    }

    async function enviar(url, corpo = {}) {
        try {
            const resposta = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': painel.dataset.csrf,
                },
                body: JSON.stringify(corpo),
            });

            if (resposta.status === 419) {
                return { resposta: 'Sua sessão expirou. Recarregue a página.', erro: true };
            }

            if (resposta.status === 429) {
                return { resposta: 'Muitas mensagens seguidas. Espere um minuto e tente de novo.', erro: true };
            }

            if (resposta.status === 422) {
                const dados = await resposta.json();
                return { resposta: dados.message, erro: true };
            }

            if (!resposta.ok) {
                throw new Error(resposta.statusText);
            }

            return await resposta.json();
        } catch {
            return { resposta: 'Não consegui falar com o servidor. Tente de novo.', erro: true };
        }
    }

    function respostaDoAssistente(dados) {
        return { texto: dados.resposta, erro: dados.erro, aguardaConfirmacao: dados.aguardaConfirmacao ?? false };
    }

    async function responderProposta(url, textoDoBotao) {
        if (ocupado) {
            return;
        }

        ocupado = true;
        conversa.at(-1).aguardaConfirmacao = false;
        adicionar({ texto: textoDoBotao, doUsuario: true });

        const dados = await enviar(url);
        adicionar(respostaDoAssistente(dados));
        ocupado = false;

        // Recarrega para o dashboard e a lista mostrarem o estoque novo. A conversa continua aberta
        if (dados.alterouEstoque) {
            setTimeout(() => location.reload(), 1200);
        }
    }

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();

        const texto = campo.value.trim();

        if (texto === '' || ocupado) {
            return;
        }

        ocupado = true;
        campo.value = '';

        const anterior = conversa.at(-1);
        if (anterior) {
            anterior.aguardaConfirmacao = false;
        }

        adicionar({ texto, doUsuario: true });

        const dados = await enviar('/assistente/mensagem', { mensagem: texto });
        adicionar(respostaDoAssistente(dados));
        ocupado = false;
        campo.focus();
    });

    botaoAbrir.addEventListener('click', abrir);
    painel.querySelector('[data-fechar]').addEventListener('click', fechar);
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !painel.hidden) {
            fechar();
        }
    });

    desenhar();

    if (sessionStorage.getItem(ABERTO)) {
        abrir();
    }
}
