@extends('layouts.app')

@section('titulo', 'Organizar categorias')

@section('conteudo')
    <div class="mx-auto max-w-3xl">

        <div class="mb-8">
            <a href="/produtos" class="voltar">&larr; Voltar para produtos</a>
            <h2 class="titulo-pagina mt-3">Organizar categorias</h2>
            <p class="mt-2 text-suave">
                Esses produtos foram cadastrados antes da categoria ser obrigatória.
                Escolha a categoria de cada um e salve tudo de uma vez. Se ficar em dúvida, deixe em branco e volte depois.
            </p>
        </div>

        @if (session('msg'))
            <p class="sucesso mb-6">{{ session('msg') }}</p>
        @endif

        @if ($errors->any())
            <p class="falha mb-6">{{ $errors->first() }}</p>
        @endif

        <form action="/produtos/categorias" method="POST" class="cartao !p-0">
            @csrf
            @method('PUT')

            <ul class="divide-y divide-linha">
                @foreach ($produtos as $produto)
                    <li class="flex flex-col gap-2 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <label for="categoria-{{ $produto->id }}" class="font-medium">{{ $produto->nome }}</label>
                            <p class="text-xs text-suave">{{ $produto->quantidade }} un. em estoque</p>
                        </div>
                        <select id="categoria-{{ $produto->id }}" name="categorias[{{ $produto->id }}]" class="campo text-sm sm:!w-64">
                            <option value="">Escolher depois</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected(old("categorias.{$produto->id}") == $categoria->id)>{{ $categoria->nome }}</option>
                            @endforeach
                        </select>
                    </li>
                @endforeach
            </ul>

            <div class="flex justify-end border-t border-linha px-6 py-4">
                <button type="submit" class="botao">Salvar todos</button>
            </div>
        </form>
    </div>
@endsection
