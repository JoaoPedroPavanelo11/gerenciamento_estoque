{{--
    Campos do formulario de produto, usados no cadastro (create) e na edição (edit).
    Recebe $produto: null no cadastro, o produto do banco na edição.

    old('campo', $padrao): se a validação falhou, mostra o que o usuario digitou.
    Se nao, mostra o valor padrao (vazio no cadastro, o valor atual do produto na edição).
--}}

<!-- Nome -->
<div class="flex flex-col gap-1.5">
    <label for="nome" class="rotulo">Nome *</label>
    <input type="text" id="nome" name="nome" value="{{ old('nome', $produto?->nome) }}" maxlength="255" required autofocus
        placeholder="Ex: Arroz 5kg" @class(['campo', 'campo-erro' => $errors->has('nome')])>
    @error('nome')
        <p class="texto-erro">{{ $message }}</p>
    @enderror
</div>

<div class="flex flex-col gap-1.5">
    <label for="categoria_id" class="rotulo">Categoria *</label>
    <select id="categoria_id" name="categoria_id" required @class(['campo', 'campo-erro' => $errors->has('categoria_id')])>
        <option value="" disabled @selected(! old('categoria_id', $produto?->categoria_id))>Escolha a categoria</option>
        @foreach ($categorias as $categoria)
            <option value="{{ $categoria->id }}" @selected(old('categoria_id', $produto?->categoria_id) == $categoria->id)>{{ $categoria->nome }}</option>
        @endforeach
    </select>
    @error('categoria_id')
        <p class="texto-erro">{{ $message }}</p>
    @enderror
</div>

<div class="flex flex-col gap-1.5">
    <div class="flex items-baseline justify-between">
        <label for="fornecedor_id" class="rotulo">Fornecedor</label>
        <a href="/fornecedores/create" class="link text-xs">+ novo fornecedor</a>
    </div>
    <select id="fornecedor_id" name="fornecedor_id" @class(['campo', 'campo-erro' => $errors->has('fornecedor_id')])>
        <option value="">Sem fornecedor</option>
        @foreach ($fornecedores as $fornecedor)
            <option value="{{ $fornecedor->id }}" @selected(old('fornecedor_id', $produto?->fornecedor_id) == $fornecedor->id)>{{ $fornecedor->nome }}</option>
        @endforeach
    </select>
    @error('fornecedor_id')
        <p class="texto-erro">{{ $message }}</p>
    @enderror
</div>

<!-- Descrição -->
<div class="flex flex-col gap-1.5">
    <div class="flex items-baseline justify-between">
        <label for="descricao" class="rotulo">Descrição</label>
        <span class="text-xs text-suave">opcional</span>
    </div>
    <textarea id="descricao" name="descricao" rows="3" placeholder="Marca, tamanho, cor, observações..."
        @class(['campo resize-none', 'campo-erro' => $errors->has('descricao')])>{{ old('descricao', $produto?->descricao) }}</textarea>
    @error('descricao')
        <p class="texto-erro">{{ $message }}</p>
    @enderror
</div>

<div class="flex flex-col gap-1.5">
    <div class="flex items-baseline justify-between">
        <label for="foto" class="rotulo">Foto</label>
        <span class="text-xs text-suave">JPG, PNG ou WEBP até 2 MB</span>
    </div>

    @if ($produto?->foto)
        <div class="flex items-center gap-4">
            <img src="{{ Storage::url($produto->foto) }}" alt="Foto atual de {{ $produto->nome }}" class="size-20 rounded-xl border border-linha object-cover">
            <label class="flex items-center gap-2 text-sm text-suave">
                <input type="checkbox" name="remover_foto" value="1" class="size-4 accent-[var(--c-esgotado)]">
                Remover foto
            </label>
        </div>
    @endif

    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
        @class(['campo text-sm file:mr-3 file:rounded-full file:border-0 file:bg-fundo file:px-4 file:py-1.5 file:text-sm', 'campo-erro' => $errors->has('foto')])>
    @error('foto')
        <p class="texto-erro">{{ $message }}</p>
    @enderror
</div>

<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

    <!-- Preço: o "R$" fica fixo dentro do campo -->
    <div class="flex flex-col gap-1.5">
        <label for="preco" class="rotulo">Preço *</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm text-suave">R$</span>
            <!-- type="text" (e nao number) para aceitar o formato brasileiro 1.500,00 -->
            <!-- Na edição o preço do banco (39.00) ja aparece no formato brasileiro (39,00) -->
            <input type="text" id="preco" name="preco"
                value="{{ old('preco', $produto ? number_format($produto->preco, 2, ',', '.') : '') }}" required
                inputmode="decimal" autocomplete="off" placeholder="0,00" data-reais
                @class(['campo !pl-11', 'campo-erro' => $errors->has('preco')])>
        </div>
        @error('preco')
            <p class="texto-erro">{{ $message }}</p>
        @enderror
    </div>

    @if ($produto)
        <!-- Na edição a quantidade não muda por aqui: toda mudança de estoque passa pela movimentação (fica registrada) -->
        <div class="flex flex-col gap-1.5">
            <span class="rotulo">Quantidade</span>
            <div class="flex min-h-11 items-center justify-between rounded-xl border border-linha bg-fundo px-4 text-sm">
                <span>{{ $produto->quantidade }} un.</span>
                <a href="/produtos/{{ $produto->id }}/movimentacoes" class="link">Movimentar estoque &rarr;</a>
            </div>
        </div>
    @else
        <!-- Quantidade: botões - e + para ajustar sem digitar -->
        <div class="flex flex-col gap-1.5">
            <div class="flex items-baseline justify-between">
                <label for="quantidade" class="rotulo">Quantidade *</label>
                <!-- Prévia da tag de situação (atualizada pelo JavaScript) -->
                <span id="previa-situacao" class="hidden"></span>
            </div>
            <div @class([
                'flex overflow-hidden rounded-xl border bg-superficie transition focus-within:border-marca focus-within:shadow-[0_0_0_4px_color-mix(in_srgb,var(--c-marca)_16%,transparent)]',
                'border-linha' => ! $errors->has('quantidade'),
                'border-esgotado' => $errors->has('quantidade'),
            ])>
                <button type="button" data-passo="-1" aria-label="Diminuir quantidade"
                    class="min-h-11 px-4 text-lg text-suave transition hover:bg-fundo hover:text-tinta active:scale-95">&minus;</button>
                <input type="number" id="quantidade" name="quantidade" value="{{ old('quantidade', $produto?->quantidade ?? 0) }}" min="0" step="1" required
                    inputmode="numeric"
                    class="w-full min-w-0 border-x border-linha bg-transparent text-center text-sm focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                <button type="button" data-passo="1" aria-label="Aumentar quantidade"
                    class="min-h-11 px-4 text-lg text-suave transition hover:bg-fundo hover:text-tinta active:scale-95">+</button>
            </div>
            @error('quantidade')
                <p class="texto-erro">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-1.5">
            <div class="flex items-baseline justify-between">
                <label for="custo_unitario" class="rotulo">Custo unitário *</label>
                <span class="text-xs text-suave">quanto você pagou</span>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm text-suave">R$</span>
                <input type="text" id="custo_unitario" name="custo_unitario" value="{{ old('custo_unitario') }}" required
                    inputmode="decimal" autocomplete="off" placeholder="0,00" data-reais
                    @class(['campo !pl-11', 'campo-erro' => $errors->has('custo_unitario')])>
            </div>
            @error('custo_unitario')
                <p class="texto-erro">{{ $message }}</p>
            @enderror
        </div>
    @endif

    <div class="flex flex-col gap-1.5">
        <div class="flex items-baseline justify-between">
            <label for="estoque_minimo" class="rotulo">Estoque mínimo *</label>
            <span class="text-xs text-suave">abaixo disso avisa</span>
        </div>
        <input type="number" id="estoque_minimo" name="estoque_minimo" min="0" step="1" required inputmode="numeric"
            value="{{ old('estoque_minimo', $produto?->estoque_minimo ?? \App\Models\Produto::ESTOQUE_MINIMO) }}"
            @class(['campo', 'campo-erro' => $errors->has('estoque_minimo')])>
        @error('estoque_minimo')
            <p class="texto-erro">{{ $message }}</p>
        @enderror
    </div>
</div>
