@extends('layouts.app')

@section('titulo', 'Lixeira')

@section('conteudo')
    <div class="mb-8">
        <h2 class="titulo-pagina">Lixeira</h2>
        <p class="mt-2 text-suave">
            Produtos excluídos ficam aqui por {{ \App\Models\Produto::DIAS_NA_LIXEIRA }} dias. Depois disso são apagados de vez.
        </p>
    </div>

    @if (session('msg'))
        <p class="sucesso mb-6">{{ session('msg') }}</p>
    @endif

    <div class="cartao !p-0">
        <ul class="divide-y divide-linha">
            @forelse ($produtos as $produto)
                <li class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $produto->nome }}</p>
                        <p class="text-xs text-suave">
                            {{ $produto->categoria?->nome ?? 'Sem categoria' }} · {{ $produto->quantidade }} un.
                            · excluído em {{ $produto->deleted_at->timezone(\App\Models\HistoricoProduto::FUSO)->format('d/m/Y') }}
                            · some em {{ $produto->diasParaSairDaLixeira() }} {{ $produto->diasParaSairDaLixeira() === 1 ? 'dia' : 'dias' }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        <form action="/produtos/lixeira/{{ $produto->id }}/restaurar" method="POST">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="botao botao-p">Restaurar</button>
                        </form>
                        <form action="/produtos/lixeira/{{ $produto->id }}" method="POST"
                            onsubmit="return confirm(@js("Apagar {$produto->nome} de vez? Isso não pode ser desfeito."))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-8 text-sm text-suave transition hover:text-esgotado">Apagar de vez</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="px-6 py-10 text-center text-suave">A lixeira está vazia.</li>
            @endforelse
        </ul>
    </div>
@endsection
