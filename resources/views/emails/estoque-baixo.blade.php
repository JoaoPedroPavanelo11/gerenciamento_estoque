<x-mail::message>
# Bom dia, {{ $nome }}!

Alguns produtos do seu estoque precisam de reposição.

@if ($acabando->isNotEmpty())
## Abaixo do estoque mínimo

<x-mail::table>
| Produto | Tem | Mínimo |
|:--------|----:|-------:|
@foreach ($acabando as $produto)
| {{ $produto->nome }} | {{ $produto->quantidade }} | {{ $produto->estoque_minimo }} |
@endforeach
</x-mail::table>
@endif

@if ($esgotados->isNotEmpty())
## Esgotados

@foreach ($esgotados as $produto)
- {{ $produto->nome }}
@endforeach
@endif

<x-mail::button :url="$urlDoEstoque">
Ver no estoque
</x-mail::button>

Esse aviso chega uma vez por dia, só quando tem produto para repor.<br>
Equipe do Gerenciador de Estoque
</x-mail::message>
