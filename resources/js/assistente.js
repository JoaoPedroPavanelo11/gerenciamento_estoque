const painel = document.getElementById('assistente');

if (painel) {
    const ABERTO = 'assistente.aberto';
    const AVISO = 'assistente.aviso';

    const botaoAbrir = document.getElementById('abrir-assistente');
    const conteudo = painel.querySelector('[data-conteudo]');

    // Cada ação é uma lista de perguntas, feitas uma de cada vez.
    // "inicial" e "dica" recebem o produto escolhido na primeira pergunta
    const ACOES = {
        cadastro: {
            titulo: 'Cadastrar produto',
            perguntas: [
                { campo: 'nome', tipo: 'texto', texto: 'Qual o nome do produto?', validar: nomeLivre },
                { campo: 'categoria_id', tipo: 'categoria', texto: 'De qual categoria ele é?' },
                { campo: 'preco', tipo: 'dinheiro', texto: 'Por quanto você vende cada unidade?' },
                { campo: 'custo', tipo: 'dinheiro', texto: 'Quanto você pagou por unidade?' },
                { campo: 'quantidade', tipo: 'inteiro', texto: 'Quantas unidades você tem agora?', inicial: () => 0 },
            ],
        },
        edicao: {
            titulo: 'Editar produto',
            perguntas: [
                { campo: 'produto_id', tipo: 'produto', texto: 'Qual produto você quer editar?' },
                { campo: 'nome', tipo: 'texto', texto: 'Qual o nome do produto?', validar: nomeLivre, inicial: (produto) => produto.nome },
                { campo: 'categoria_id', tipo: 'categoria', texto: 'De qual categoria ele é?', inicial: (produto) => produto.categoriaId },
                { campo: 'preco', tipo: 'dinheiro', texto: 'Por quanto você vende cada unidade?', inicial: (produto) => produto.preco },
                { campo: 'descricao', tipo: 'texto', longo: true, opcional: true, texto: 'Qual a descrição?', inicial: (produto) => produto.descricao },
            ],
        },
        exclusao: {
            titulo: 'Excluir produto',
            perguntas: [
                { campo: 'produto_id', tipo: 'produto', texto: 'Qual produto você quer excluir?' },
            ],
        },
        entrada: {
            titulo: 'Registrar entrada',
            perguntas: [
                { campo: 'produto_id', tipo: 'produto', texto: 'Qual produto chegou?' },
                { campo: 'quantidade', tipo: 'inteiro', minimo: 1, texto: 'Quantas unidades chegaram?', dica: (produto) => `Hoje há ${produto.quantidade} un.` },
                {
                    campo: 'valor', tipo: 'dinheiro', opcional: true, texto: 'Quanto você pagou por unidade?',
                    dica: (produto) => `Deixe em branco para usar o custo médio (${reais(produto.custoMedio)}).`,
                },
            ],
        },
        saida: {
            titulo: 'Registrar saída',
            perguntas: [
                { campo: 'produto_id', tipo: 'produto', texto: 'Qual produto saiu?' },
                { campo: 'quantidade', tipo: 'inteiro', minimo: 1, texto: 'Quantas unidades saíram?', dica: (produto) => `Há ${produto.quantidade} un. em estoque.` },
                {
                    campo: 'valor', tipo: 'dinheiro', opcional: true, texto: 'Por quanto vendeu cada uma?',
                    inicial: (produto) => produto.preco, dica: () => 'Deixe em branco se não souber o valor.',
                },
            ],
        },
        ajuste: {
            titulo: 'Ajustar estoque',
            perguntas: [
                { campo: 'produto_id', tipo: 'produto', texto: 'Qual produto você contou?' },
                { campo: 'quantidade', tipo: 'inteiro', texto: 'Quantas unidades você contou?', dica: (produto) => `O sistema mostra ${produto.quantidade} un.` },
            ],
        },
    };

    let acao = null;
    let passo = 0;
    let respostas = {};
    let opcoes = { produtos: [], categorias: [] };
    let ocupado = false;

    // ---------- Peças da tela ----------

    function criar(tag, classes = '', texto = '') {
        const elemento = document.createElement(tag);
        elemento.className = classes;
        elemento.textContent = texto;

        return elemento;
    }

    // O segundo clique de um duplo clique cairia no botão da tela seguinte, por isso é ignorado
    function botao(texto, classes, aoClicar) {
        const elemento = criar('button', classes, texto);
        elemento.type = 'button';
        elemento.addEventListener('click', (evento) => {
            if (evento.detail <= 1) {
                aoClicar();
            }
        });

        return elemento;
    }

    function aviso(texto, erro = false) {
        return criar('p', 'rounded-2xl bg-fundo px-4 py-3 text-sm' + (erro ? ' text-esgotado' : ''), texto);
    }

    function carregando(texto) {
        mostrar(criar('p', 'text-sm text-suave', texto));
    }

    function mostrar(...elementos) {
        conteudo.replaceChildren(...elementos);
        conteudo.scrollTop = 0;
        conteudo.querySelector('[data-foco], button')?.focus();
    }

    // ---------- Números ----------

    function reais(valor) {
        return Number(valor).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
    }

    // Formato brasileiro: "1.500,90" -> 1500.9, "6,50" -> 6.5, "1.500" -> 1500
    function paraNumero(texto) {
        let numero = texto.replace(/^R\$\s*/i, '');

        if (numero.includes(',')) {
            numero = numero.replaceAll('.', '').replace(',', '.');
        } else if (/^\d{1,3}(\.\d{3})+$/.test(numero)) {
            numero = numero.replaceAll('.', '');
        }

        return /^\d+(\.\d+)?$/.test(numero) ? Number(numero) : NaN;
    }

    function paraTexto(tipo, valor) {
        if (valor === null || valor === undefined) {
            return '';
        }

        if (tipo === 'dinheiro') {
            return valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        return String(valor);
    }

    function semAcento(texto) {
        return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    }

    // ---------- Respostas ----------

    function produtoEscolhido() {
        return opcoes.produtos.find((produto) => produto.id === respostas.produto_id);
    }

    function valorAtual(pergunta) {
        if (pergunta.campo in respostas) {
            return respostas[pergunta.campo];
        }

        return pergunta.inicial?.(produtoEscolhido()) ?? null;
    }

    // O servidor confere de novo. Aqui é só para o erro aparecer já na pergunta do nome
    function nomeLivre(nome) {
        const atual = produtoEscolhido();
        const repetido = opcoes.produtos.some((produto) => produto !== atual && produto.nome.toLowerCase() === nome.toLowerCase());

        return repetido ? 'Já existe um produto com esse nome.' : null;
    }

    // Devolve { valor } ou { erro }
    function lerResposta(pergunta, texto) {
        texto = texto.trim();

        if (texto === '') {
            return pergunta.opcional ? { valor: null } : { erro: 'Responda para continuar.' };
        }

        let valor = texto;

        if (pergunta.tipo === 'inteiro') {
            if (!/^\d+$/.test(texto)) {
                return { erro: 'Use um número inteiro, sem vírgula.' };
            }

            valor = Number(texto);

            if (valor < (pergunta.minimo ?? 0)) {
                return { erro: `Precisa ser pelo menos ${pergunta.minimo}.` };
            }
        }

        if (pergunta.tipo === 'dinheiro') {
            valor = paraNumero(texto);

            if (Number.isNaN(valor)) {
                return { erro: 'Use um valor como 10,50.' };
            }
        }

        const problema = pergunta.validar?.(valor);

        return problema ? { erro: problema } : { valor };
    }

    function responder(campo, valor) {
        // Trocar de produto apaga as outras respostas, que vinham preenchidas com os dados do anterior
        if (campo === 'produto_id' && respostas.produto_id !== valor) {
            respostas = {};
        }

        respostas[campo] = valor;
        passo++;

        if (passo < ACOES[acao].perguntas.length) {
            telaPergunta();
        } else {
            propor();
        }
    }

    function voltar() {
        if (passo === 0) {
            telaInicial();
            return;
        }

        passo--;
        telaPergunta();
    }

    // ---------- Telas ----------

    function telaInicial(mensagem = null) {
        acao = null;

        const lista = criar('div', 'grid grid-cols-2 gap-2');
        for (const [chave, definicao] of Object.entries(ACOES)) {
            lista.append(botao(definicao.titulo, 'botao-contorno botao-p w-full', () => comecar(chave)));
        }

        mostrar(
            ...(mensagem ? [aviso(mensagem.texto, mensagem.erro)] : []),
            criar('h3', 'text-lg font-semibold', 'O que você quer fazer?'),
            lista,
        );
    }

    function telaPergunta(erro = '') {
        const definicao = ACOES[acao];
        const pergunta = definicao.perguntas[passo];
        const dica = pergunta.dica?.(produtoEscolhido());

        const cabecalho = criar('div');
        cabecalho.append(
            criar('p', 'text-xs uppercase tracking-wide text-suave', `${definicao.titulo} · ${passo + 1} de ${definicao.perguntas.length}`),
            criar('h3', 'mt-1 text-lg font-semibold', pergunta.texto),
        );

        if (dica) {
            cabecalho.append(criar('p', 'mt-1 text-sm text-suave', dica));
        }

        const resposta = pergunta.tipo === 'produto' || pergunta.tipo === 'categoria'
            ? escolha(pergunta)
            : campo(pergunta, erro);

        mostrar(cabecalho, resposta);
    }

    // Pergunta de digitar: texto, número inteiro ou valor em reais
    function campo(pergunta, erro) {
        const formulario = criar('form', 'flex flex-col gap-3');
        const entrada = criar(pergunta.longo ? 'textarea' : 'input', 'campo' + (pergunta.longo ? ' min-h-28' : ''));
        const mensagemDeErro = criar('p', 'text-sm text-esgotado', erro);

        entrada.value = paraTexto(pergunta.tipo, valorAtual(pergunta));
        entrada.setAttribute('aria-label', pergunta.texto);
        entrada.autocomplete = 'off';
        entrada.dataset.foco = '';

        if (pergunta.tipo === 'inteiro') {
            entrada.inputMode = 'numeric';
        }

        if (pergunta.tipo === 'dinheiro') {
            entrada.inputMode = 'decimal';
            entrada.placeholder = 'Ex: 10,50';
        }

        if (pergunta.opcional && pergunta.tipo === 'texto') {
            entrada.placeholder = 'Opcional';
        }

        if (erro) {
            entrada.classList.add('campo-erro');
        }

        const proximo = criar('button', 'botao botao-p', 'Próximo');
        proximo.type = 'submit';

        const rodape = criar('div', 'flex gap-2');
        rodape.append(botao('Voltar', 'botao-contorno botao-p', voltar), proximo);

        formulario.append(entrada, mensagemDeErro, rodape);
        formulario.addEventListener('submit', (evento) => {
            evento.preventDefault();

            const lida = lerResposta(pergunta, entrada.value);

            if (lida.erro) {
                mensagemDeErro.textContent = lida.erro;
                entrada.classList.add('campo-erro');
                entrada.focus();
                return;
            }

            responder(pergunta.campo, lida.valor);
        });

        return formulario;
    }

    // Pergunta de escolher: produto (com busca) ou categoria
    function escolha(pergunta) {
        const ehProduto = pergunta.tipo === 'produto';
        const itens = ehProduto ? opcoes.produtos : opcoes.categorias;
        const marcado = valorAtual(pergunta);
        const bloco = criar('div', 'flex flex-col gap-3');
        const lista = criar('div', 'flex flex-col gap-2');

        function desenharLista(busca = '') {
            const encontrados = itens.filter((item) => semAcento(item.nome).includes(semAcento(busca)));

            lista.replaceChildren(...encontrados.map((item) => opcao(item, ehProduto, item.id === marcado, () => responder(pergunta.campo, item.id))));

            if (encontrados.length === 0) {
                lista.append(criar('p', 'text-sm text-suave', itens.length === 0 ? 'Você ainda não tem produtos cadastrados.' : 'Nada encontrado.'));
            }
        }

        if (ehProduto && itens.length > 0) {
            const busca = criar('input', 'campo');
            busca.placeholder = 'Buscar produto';
            busca.setAttribute('aria-label', 'Buscar produto');
            busca.autocomplete = 'off';
            busca.dataset.foco = '';
            busca.addEventListener('input', () => desenharLista(busca.value));
            bloco.append(busca);
        }

        desenharLista();
        bloco.append(lista, botao('Voltar', 'botao-contorno botao-p self-start', voltar));

        return bloco;
    }

    function opcao(item, mostrarQuantidade, marcado, aoClicar) {
        const classes = 'flex w-full items-center justify-between gap-3 rounded-xl border px-4 py-3 text-left text-sm transition-colors hover:border-marca';
        const elemento = botao('', classes + (marcado ? ' border-marca bg-fundo' : ' border-linha'), aoClicar);

        elemento.append(criar('span', 'font-medium', item.nome));

        if (mostrarQuantidade) {
            elemento.append(criar('span', 'shrink-0 text-xs text-suave', `${item.quantidade} un.`));
        }

        if (marcado) {
            elemento.setAttribute('aria-current', 'true');
        }

        return elemento;
    }

    function telaResumo(texto) {
        const rodape = criar('div', 'flex flex-wrap gap-2');
        rodape.append(
            botao('Confirmar', 'botao botao-p' + (acao === 'exclusao' ? ' botao-perigo' : ''), confirmar),
            botao('Voltar', 'botao-contorno botao-p', voltarDoResumo),
            botao('Cancelar', 'botao-contorno botao-p', cancelar),
        );

        mostrar(
            criar('p', 'text-xs uppercase tracking-wide text-suave', 'Confira antes de confirmar'),
            aviso(texto),
            rodape,
        );
    }

    function telaErro(texto) {
        const rodape = criar('div', 'flex flex-wrap gap-2');
        rodape.append(
            botao('Voltar', 'botao-contorno botao-p', voltarDoResumo),
            botao('Começar de novo', 'botao-contorno botao-p', () => telaInicial()),
        );

        mostrar(aviso(texto, true), rodape);
    }

    function voltarDoResumo() {
        passo = ACOES[acao].perguntas.length - 1;
        telaPergunta();
    }

    // ---------- Servidor ----------

    async function chamar(metodo, url, corpo = null) {
        try {
            const resposta = await fetch(url, {
                method: metodo,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': painel.dataset.csrf,
                },
                body: corpo ? JSON.stringify(corpo) : null,
            });

            if (resposta.status === 419) {
                return { erro: true, resposta: 'Sua sessão expirou. Recarregue a página.' };
            }

            if (resposta.status === 429) {
                return { erro: true, resposta: 'Muitos pedidos seguidos. Espere um minuto e tente de novo.' };
            }

            if (resposta.status === 422) {
                const dados = await resposta.json();
                return { erro: true, resposta: dados.message, campos: dados.errors };
            }

            if (!resposta.ok) {
                throw new Error(resposta.statusText);
            }

            return await resposta.json();
        } catch {
            return { erro: true, resposta: 'Não consegui falar com o servidor. Tente de novo.' };
        }
    }

    // Busca as listas de novo a cada ação, para os saldos estarem atualizados
    async function comecar(chave) {
        carregando('Carregando...');

        const dados = await chamar('GET', '/assistente/opcoes');

        if (dados.erro) {
            telaInicial({ texto: dados.resposta, erro: true });
            return;
        }

        opcoes = dados;
        acao = chave;
        passo = 0;
        respostas = {};
        telaPergunta();
    }

    async function propor() {
        carregando('Conferindo...');

        const dados = await chamar('POST', '/assistente/propor', { acao, ...respostas });

        if (dados.campos) {
            voltarParaOCampo(dados.campos);
        } else if (dados.erro) {
            telaErro(dados.resposta);
        } else {
            telaResumo(dados.resposta);
        }
    }

    // Erro de validação: volta para a pergunta do primeiro campo recusado
    function voltarParaOCampo(campos) {
        const perguntas = ACOES[acao].perguntas;
        const indice = perguntas.findIndex((pergunta) => campos[pergunta.campo]);

        if (indice === -1) {
            telaErro(Object.values(campos)[0][0]);
            return;
        }

        passo = indice;
        telaPergunta(campos[perguntas[indice].campo][0]);
    }

    async function confirmar() {
        if (ocupado) {
            return;
        }

        ocupado = true;
        carregando('Salvando...');

        const dados = await chamar('POST', '/assistente/confirmar');
        ocupado = false;

        if (dados.erro) {
            telaInicial({ texto: dados.resposta, erro: true });
            return;
        }

        // Recarrega para a lista e o dashboard mostrarem o estoque novo. O aviso aparece quando a página volta
        sessionStorage.setItem(AVISO, dados.resposta);
        location.reload();
    }

    async function cancelar() {
        await chamar('POST', '/assistente/cancelar');
        telaInicial({ texto: 'Tudo bem, nada foi alterado.', erro: false });
    }

    // ---------- Abrir e fechar ----------

    function abrir() {
        painel.hidden = false;
        botaoAbrir.hidden = true;
        botaoAbrir.setAttribute('aria-expanded', 'true');
        sessionStorage.setItem(ABERTO, '1');
        conteudo.querySelector('[data-foco], button')?.focus();
    }

    function fechar() {
        painel.hidden = true;
        botaoAbrir.hidden = false;
        botaoAbrir.setAttribute('aria-expanded', 'false');
        sessionStorage.removeItem(ABERTO);
    }

    botaoAbrir.addEventListener('click', abrir);
    painel.querySelector('[data-fechar]').addEventListener('click', fechar);
    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && !painel.hidden) {
            fechar();
        }
    });

    const avisoGuardado = sessionStorage.getItem(AVISO);
    sessionStorage.removeItem(AVISO);
    telaInicial(avisoGuardado ? { texto: avisoGuardado, erro: false } : null);

    if (sessionStorage.getItem(ABERTO)) {
        abrir();
    }
}
