@extends('layouts.app')

@section('titulo', 'Fornecedores')

@section('conteudo')
    <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="titulo-pagina">Fornecedores</h2>
            <p class="mt-2 text-suave">De quem você compra os produtos.</p>
        </div>
        <a href="/fornecedores/create" class="botao botao-p">+ Novo fornecedor</a>
    </div>

    @if (session('msg'))
        <p class="sucesso mb-6">{{ session('msg') }}</p>
    @endif

    <div class="cartao !p-0">
        <ul class="divide-y divide-linha">
            @forelse ($fornecedores as $fornecedor)
                <li class="flex flex-col gap-3 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $fornecedor->nome }}</p>
                        <p class="text-xs text-suave">
                            {{ collect([$fornecedor->cnpjFormatado(), $fornecedor->telefone, $fornecedor->email])->filter()->join(' · ') ?: 'Sem contato cadastrado' }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-sm text-suave">
                            {{ $fornecedor->produtos_count }} {{ $fornecedor->produtos_count === 1 ? 'produto' : 'produtos' }}
                        </span>
                        <a href="/fornecedores/{{ $fornecedor->id }}/edit" class="botao-contorno botao-p">Editar</a>
                        <form action="/fornecedores/{{ $fornecedor->id }}" method="POST"
                            onsubmit="return confirm(@js("Excluir {$fornecedor->nome}? Os produtos dele continuam no estoque, só ficam sem fornecedor."))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-8 text-sm text-suave transition hover:text-esgotado">Excluir</button>
                        </form>
                    </div>
                </li>
            @empty
                <li class="px-6 py-10 text-center text-suave">Nenhum fornecedor cadastrado ainda.</li>
            @endforelse
        </ul>
    </div>
@endsection
