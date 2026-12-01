@if (session('msg'))
    <p>{{ session('msg') }}</p>
@endif

<h1>Produtos</h1>

<table>
    <thead> 
        <tr>
            <th>Nome</th>
            <th>Descrição</th>
            <th>Preço</th>
            <th>Quantidade</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($produtos as $produto)
        <tr>
            <td>{{ $produto->nome }}</td>
            <td>{{ $produto->descricao }}</td>
            <td>{{ $produto->preco }}</td>
            <td>{{ $produto->quantidade }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="4">Nenhum produto cadastrado</td>
        </tr>
        @endforelse
    </tbody>
</table>