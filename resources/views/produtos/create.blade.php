@extends('layouts.app')

@section('titulo', 'Novo produto')

@section('conteudo')
    <div class="mx-auto max-w-2xl">

        <!-- Cabeçalho -->
        <div class="mb-6">
            <a href="/produtos" class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                &larr; Voltar para produtos
            </a>
            <h2 class="mt-2 text-xl font-medium">Novo produto</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Preencha os dados abaixo. Os campos com * são obrigatórios.</p>
        </div>

        <!-- Mensagem de sucesso (aparece quando usa "Salvar e cadastrar outro") -->
        @if (session('msg'))
            <p class="mb-6 rounded-xl bg-green-50 p-4 text-sm text-green-800 dark:bg-green-950 dark:text-green-300">
                {{ session('msg') }}
            </p>
        @endif

        <form action="/produtos" method="POST"
            class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            @csrf

            <!-- Nome -->
            <div class="flex flex-col gap-1.5">
                <label for="nome" class="text-sm font-medium">Nome *</label>
                <input type="text" id="nome" name="nome" value="{{ old('nome') }}" maxlength="255" required autofocus
                    placeholder="Ex: Arroz 5kg" @class([
                        'rounded-xl border bg-white px-4 py-2.5 text-sm transition focus:outline-none focus:ring-4 dark:bg-gray-950',
                        'border-gray-300 focus:border-blue-500 focus:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('nome'),
                        'border-red-500 focus:ring-red-500/15' => $errors->has('nome'),
                    ])>
                @error('nome')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <!-- Descrição -->
            <div class="flex flex-col gap-1.5">
                <div class="flex items-baseline justify-between">
                    <label for="descricao" class="text-sm font-medium">Descrição</label>
                    <span class="text-xs text-gray-400">opcional</span>
                </div>
                <textarea id="descricao" name="descricao" rows="3" placeholder="Marca, tamanho, cor, observações..."
                    @class([
                        'resize-none rounded-xl border bg-white px-4 py-2.5 text-sm transition focus:outline-none focus:ring-4 dark:bg-gray-950',
                        'border-gray-300 focus:border-blue-500 focus:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('descricao'),
                        'border-red-500 focus:ring-red-500/15' => $errors->has('descricao'),
                    ])>{{ old('descricao') }}</textarea>
                @error('descricao')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

                <!-- Preço: o "R$" fica fixo dentro do campo -->
                <div class="flex flex-col gap-1.5">
                    <label for="preco" class="text-sm font-medium">Preço *</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm text-gray-500 dark:text-gray-400">R$</span>
                        <!-- type="text" (e nao number) para aceitar o formato brasileiro 1.500,00 -->
                        <input type="text" id="preco" name="preco" value="{{ old('preco') }}" required
                            inputmode="decimal" autocomplete="off" placeholder="0,00" @class([
                                'w-full rounded-xl border bg-white py-2.5 pl-11 pr-4 text-sm transition focus:outline-none focus:ring-4 dark:bg-gray-950',
                                'border-gray-300 focus:border-blue-500 focus:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('preco'),
                                'border-red-500 focus:ring-red-500/15' => $errors->has('preco'),
                            ])>
                    </div>
                    @error('preco')
                        <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Quantidade: botões - e + para ajustar sem digitar -->
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-baseline justify-between">
                        <label for="quantidade" class="text-sm font-medium">Quantidade *</label>
                        <!-- Prévia da tag de situação (atualizada pelo JavaScript) -->
                        <span id="previa-situacao" class="hidden rounded-full px-2 py-0.5 text-xs font-medium"></span>
                    </div>
                    <div @class([
                        'flex overflow-hidden rounded-xl border bg-white transition focus-within:ring-4 dark:bg-gray-950',
                        'border-gray-300 focus-within:border-blue-500 focus-within:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('quantidade'),
                        'border-red-500 focus-within:ring-red-500/15' => $errors->has('quantidade'),
                    ])>
                        <button type="button" data-passo="-1" aria-label="Diminuir quantidade"
                            class="px-4 text-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">&minus;</button>
                        <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', 0) }}" min="0" step="1" required
                            inputmode="numeric" data-estoque-minimo="{{ \App\Models\Produto::ESTOQUE_MINIMO }}"
                            class="w-full min-w-0 border-x border-gray-200 bg-transparent py-2.5 text-center text-sm focus:outline-none dark:border-gray-800 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                        <button type="button" data-passo="1" aria-label="Aumentar quantidade"
                            class="px-4 text-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">+</button>
                    </div>
                    @error('quantidade')
                        <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Botões
                 "Salvar" vem primeiro no HTML: é ele que o Enter aciona.
                 O sm:flex-row-reverse só inverte a ordem na tela, para o botão principal ficar na direita. -->
            <div class="flex flex-col gap-3 border-t border-gray-200 pt-6 sm:flex-row-reverse sm:items-center dark:border-gray-800">
                <button type="submit" name="acao" value="salvar"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/30">
                    Salvar
                </button>
                <button type="submit" name="acao" value="salvar_e_novo"
                    class="rounded-xl border border-gray-300 px-5 py-2.5 text-sm font-medium transition hover:bg-gray-100 focus:outline-none focus:ring-4 focus:ring-gray-500/20 dark:border-gray-700 dark:hover:bg-gray-800">
                    Salvar e cadastrar outro
                </button>
                <a href="/produtos"
                    class="rounded-xl px-5 py-2.5 text-center text-sm text-gray-500 hover:text-gray-900 sm:mr-auto dark:text-gray-400 dark:hover:text-gray-100">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        const quantidade = document.getElementById('quantidade');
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

        // ===== Preço no formato brasileiro =====
        const preco = document.getElementById('preco');

        // Converte o que foi digitado em numero. Mesma regra do ProdutoController::precoParaNumero()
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

        // Enquanto digita: so deixa numeros, ponto e virgula
        preco.addEventListener('input', () => {
            preco.value = preco.value.replace(/[^\d.,]/g, '');
        });

        // Ao sair do campo: completa os centavos (10 -> 10,00 / 1500 -> 1.500,00)
        function formatarPreco() {
            const numero = precoParaNumero(preco.value);

            if (! isNaN(numero)) {
                preco.value = numero.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        }

        preco.addEventListener('blur', formatarPreco);
        formatarPreco(); // formata tambem quando a pagina volta com erro de validação
    </script>
@endpush
