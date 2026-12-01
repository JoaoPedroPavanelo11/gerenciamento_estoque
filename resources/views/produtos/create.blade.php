<form action="/produtos" method="POST">
    @csrf
    <label for="nome">Nome</label>
    <input type="text" id="nome" name="nome">

    <label for="descricao">Descrição</label>
    <input type="text" id="descricao" name="descricao">

    <label for="preco">Preço</label>
    <input type="number" step="0.01" id="preco" name="preco">

    <label for="quantidade">Quantidade</label>
    <input type="number" min="0" id="quantidade" name="quantidade">

    <button type="submit">Salvar</button>
</form>