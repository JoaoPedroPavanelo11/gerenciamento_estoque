<x-mail::message>
# Olá, {{ $nome }}!

Obrigado por escolher o Gerenciador de Estoque. Sua conta já está pronta para uso.

Por lá você cadastra os produtos, registra entradas e saídas, acompanha o lucro de cada venda e gera relatórios em PDF para os seus clientes.

<x-mail::button :url="$urlDoEstoque">
Abrir meu estoque
</x-mail::button>

Bom trabalho,<br>
Equipe do Gerenciador de Estoque
</x-mail::message>
