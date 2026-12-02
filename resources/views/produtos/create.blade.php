<form action="/produtos" method="POST">
    @csrf
    <label for="nome">Nome</label>
    <input type="text" id="nome" name="nome" value="{{ old('nome') }}">
    @error('nome')
    <p>{{ $message }}</p>
    @enderror

    <label for="descricao">Descrição</label>
    <input type="text" id="descricao" name="descricao" value="{{ old('descricao') }}">

    <label for="preco">Preço</label>
    <input type="number" step="0.01" id="preco" name="preco" value="{{ old('preco') }}">
    @error('preco')
    <p>{{ $message }}</p>
    @enderror

    <label for="quantidade">Quantidade</label>
    <input type="number" min="0" id="quantidade" name="quantidade" value="{{ old('quantidade') }}">
    @error('quantidade')
    <p>{{ $message }}</p>
    @enderror

    <button type="submit">Salvar</button>
</form>