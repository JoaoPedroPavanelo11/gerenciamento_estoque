<div class="flex flex-col gap-1.5">
    <label for="nome" class="rotulo">Nome *</label>
    <input type="text" id="nome" name="nome" value="{{ old('nome', $fornecedor?->nome) }}" maxlength="120" required autofocus
        placeholder="Ex: Depósito São José" @class(['campo', 'campo-erro' => $errors->has('nome')])>
    @error('nome')
        <p class="texto-erro">{{ $message }}</p>
    @enderror
</div>

<div class="flex flex-col gap-1.5">
    <div class="flex items-baseline justify-between">
        <label for="cnpj" class="rotulo">CNPJ</label>
        <span class="text-xs text-suave">opcional</span>
    </div>
    <input type="text" id="cnpj" name="cnpj" value="{{ old('cnpj', $fornecedor?->cnpjFormatado()) }}" maxlength="18"
        inputmode="numeric" placeholder="00.000.000/0000-00" @class(['campo', 'campo-erro' => $errors->has('cnpj')])>
    @error('cnpj')
        <p class="texto-erro">{{ $message }}</p>
    @enderror
</div>

<div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
    <div class="flex flex-col gap-1.5">
        <label for="telefone" class="rotulo">Telefone</label>
        <input type="tel" id="telefone" name="telefone" value="{{ old('telefone', $fornecedor?->telefone) }}" maxlength="20"
            placeholder="(14) 99999-0000" @class(['campo', 'campo-erro' => $errors->has('telefone')])>
        @error('telefone')
            <p class="texto-erro">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col gap-1.5">
        <label for="email" class="rotulo">E-mail</label>
        <input type="email" id="email" name="email" value="{{ old('email', $fornecedor?->email) }}" maxlength="255"
            placeholder="vendas@fornecedor.com" @class(['campo', 'campo-erro' => $errors->has('email')])>
        @error('email')
            <p class="texto-erro">{{ $message }}</p>
        @enderror
    </div>
</div>
