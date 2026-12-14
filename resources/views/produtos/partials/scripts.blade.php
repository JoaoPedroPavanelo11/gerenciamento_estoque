{{-- JavaScript do formulario de produto (create e edit): botões de quantidade, prévia da situação e preço em R$ --}}
<script>
    // O campo de quantidade so existe no cadastro (na edição o estoque muda pela movimentação)
    const quantidade = document.getElementById('quantidade');

    if (quantidade) {
        const previa = document.getElementById('previa-situacao');
        // O limite vem do PHP (Produto::ESTOQUE_MINIMO) pelo atributo data-estoque-minimo
        const estoqueMinimo = Number(quantidade.dataset.estoqueMinimo);

        // Mesma regra do Produto::situacao(), so que no navegador para mostrar a tag enquanto digita
        const situacoes = {
            esgotado: { texto: 'Esgotado', classes: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' },
            baixo: { texto: 'Estoque baixo', classes: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300' },
            em_estoque: { texto: 'Em estoque', classes: 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300' },
        };

        function atualizarPrevia() {
            if (quantidade.value === '') {
                previa.className = 'hidden';
                return;
            }

            const valor = Number(quantidade.value);
            const chave = valor <= 0 ? 'esgotado' : (valor < estoqueMinimo ? 'baixo' : 'em_estoque');

            previa.textContent = situacoes[chave].texto;
            previa.className = 'rounded-full px-2 py-0.5 text-xs font-medium ' + situacoes[chave].classes;
        }

        // Botões - e + (nunca deixa ficar negativo)
        document.querySelectorAll('[data-passo]').forEach((botao) => {
            botao.addEventListener('click', () => {
                const novo = (Number(quantidade.value) || 0) + Number(botao.dataset.passo);
                quantidade.value = Math.max(0, novo);
                atualizarPrevia();
            });
        });

        quantidade.addEventListener('input', atualizarPrevia);
        atualizarPrevia();
    }

    // ===== Valores em reais (preço e custo) no formato brasileiro =====

    // Converte o que foi digitado em numero. Mesma regra do Controller::precoParaNumero()
    //   "1.500,90" -> 1500.9   "10,5" -> 10.5   "1.500" -> 1500   "10" -> 10
    function precoParaNumero(texto) {
        let valor = texto.replace(/R\$|\s/g, '');

        if (valor.includes(',')) {
            // Tem virgula: os pontos sao de milhar e a virgula separa os centavos
            valor = valor.replace(/\./g, '').replace(',', '.');
        } else if (/^\d{1,3}(\.\d{3})+$/.test(valor)) {
            // So pontos de milhar, sem centavos (ex: 1.500)
            valor = valor.replace(/\./g, '');
        }

        return valor === '' ? NaN : Number(valor);
    }

    document.querySelectorAll('[data-reais]').forEach((campo) => {
        // Enquanto digita: so deixa numeros, ponto e virgula
        campo.addEventListener('input', () => {
            campo.value = campo.value.replace(/[^\d.,]/g, '');
        });

        // Ao sair do campo: completa os centavos (10 -> 10,00 / 1500 -> 1.500,00)
        function formatar() {
            const numero = precoParaNumero(campo.value);

            if (! isNaN(numero)) {
                campo.value = numero.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        }

        campo.addEventListener('blur', formatar);
        formatar(); // formata tambem quando a pagina volta com erro de validação
    });
</script>
