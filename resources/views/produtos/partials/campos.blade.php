{{--
    Campos do formulario de produto, usados no cadastro (create) e na edição (edit).
    Recebe $produto: null no cadastro, o produto do banco na edição.

    old('campo', $padrao): se a validação falhou, mostra o que o usuario digitou.
    Se nao, mostra o valor padrao (vazio no cadastro, o valor atual do produto na edição).
--}}

<!-- Nome -->
<div class="flex flex-col gap-1.5">
    <label for="nome" class="text-sm font-medium">Nome *</label>
    <input type="text" id="nome" name="nome" value="{{ old('nome', $produto?->nome) }}" maxlength="255" required autofocus
        placeholder="Ex: Arroz 5kg" @class([
            'rounded-xl border bg-white px-4 py-2.5 text-sm transition focus:outline-none focus:ring-4 dark:bg-gray-950',
            'border-gray-300 focus:border-blue-500 focus:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('nome'),
            'border-red-500 focus:ring-red-500/15' => $errors->has('nome'),
        ])>
    @error('nome')
        <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<div class="flex flex-col gap-1.5">
    <label for="categoria_id" class="text-sm font-medium">Categoria *</label>
    <select id="categoria_id" name="categoria_id" required @class([
            'rounded-xl border bg-white px-4 py-2.5 text-sm transition focus:outline-none focus:ring-4 dark:bg-gray-950',
            'border-gray-300 focus:border-blue-500 focus:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('categoria_id'),
            'border-red-500 focus:ring-red-500/15' => $errors->has('categoria_id'),
        ])>
        <option value="" disabled @selected(! old('categoria_id', $produto?->categoria_id))>Escolha a categoria</option>
        @foreach ($categorias as $categoria)
            <option value="{{ $categoria->id }}" @selected(old('categoria_id', $produto?->categoria_id) == $categoria->id)>{{ $categoria->nome }}</option>
        @endforeach
    </select>
    @error('categoria_id')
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
        ])>{{ old('descricao', $produto?->descricao) }}</textarea>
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
            <!-- Na edição o preço do banco (39.00) ja aparece no formato brasileiro (39,00) -->
            <input type="text" id="preco" name="preco"
                value="{{ old('preco', $produto ? number_format($produto->preco, 2, ',', '.') : '') }}" required
                inputmode="decimal" autocomplete="off" placeholder="0,00" data-reais @class([
                    'w-full rounded-xl border bg-white py-2.5 pl-11 pr-4 text-sm transition focus:outline-none focus:ring-4 dark:bg-gray-950',
                    'border-gray-300 focus:border-blue-500 focus:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('preco'),
                    'border-red-500 focus:ring-red-500/15' => $errors->has('preco'),
                ])>
        </div>
        @error('preco')
            <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </div>

    @if ($produto)
        <!-- Na edição a quantidade não muda por aqui: toda mudança de estoque passa pela movimentação (fica registrada) -->
        <div class="flex flex-col gap-1.5">
            <span class="text-sm font-medium">Quantidade</span>
            <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm dark:border-gray-800 dark:bg-gray-950">
                <span>{{ $produto->quantidade }} un.</span>
                <a href="/produtos/{{ $produto->id }}/movimentacoes" class="text-blue-600 hover:underline dark:text-blue-400">Movimentar estoque &rarr;</a>
            </div>
        </div>
    @else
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
                <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', $produto?->quantidade ?? 0) }}" min="0" step="1" required
                    inputmode="numeric" data-estoque-minimo="{{ \App\Models\Produto::ESTOQUE_MINIMO }}"
                    class="w-full min-w-0 border-x border-gray-200 bg-transparent py-2.5 text-center text-sm focus:outline-none dark:border-gray-800 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                <button type="button" data-passo="1" aria-label="Aumentar quantidade"
                    class="px-4 text-lg text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">+</button>
            </div>
            @error('quantidade')
                <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <div class="flex items-baseline justify-between">
                <label for="custo_unitario" class="text-sm font-medium">Custo unitário *</label>
                <span class="text-xs text-gray-400">quanto você pagou</span>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm text-gray-500 dark:text-gray-400">R$</span>
                <input type="text" id="custo_unitario" name="custo_unitario" value="{{ old('custo_unitario') }}" required
                    inputmode="decimal" autocomplete="off" placeholder="0,00" data-reais @class([
                        'w-full rounded-xl border bg-white py-2.5 pl-11 pr-4 text-sm transition focus:outline-none focus:ring-4 dark:bg-gray-950',
                        'border-gray-300 focus:border-blue-500 focus:ring-blue-500/15 dark:border-gray-700' => ! $errors->has('custo_unitario'),
                        'border-red-500 focus:ring-red-500/15' => $errors->has('custo_unitario'),
                    ])>
            </div>
            @error('custo_unitario')
                <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
    @endif
</div>
