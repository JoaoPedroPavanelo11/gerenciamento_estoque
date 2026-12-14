@extends('layouts.app')

@section('titulo', 'Organizar categorias')

@section('conteudo')
    <div class="mx-auto max-w-3xl">

        <div class="mb-6">
            <a href="/produtos" class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">&larr; Voltar para produtos</a>
            <h2 class="mt-2 text-xl font-medium">Organizar categorias</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Esses produtos foram cadastrados antes da categoria ser obrigatória.
                Escolha a categoria de cada um e salve tudo de uma vez. Se ficar em dúvida, deixe em branco e volte depois.
            </p>
        </div>

        @if (session('msg'))
            <p class="mb-6 rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-300">{{ session('msg') }}</p>
        @endif

        @if ($errors->any())
            <p class="mb-6 rounded-md bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-300">{{ $errors->first() }}</p>
        @endif

        <form action="/produtos/categorias" method="POST"
            class="rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-800 dark:bg-gray-900">
            @csrf
            @method('PUT')

            <ul class="divide-y divide-gray-200 dark:divide-gray-800">
                @foreach ($produtos as $produto)
                    <li class="flex flex-col gap-2 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <label for="categoria-{{ $produto->id }}" class="font-medium">{{ $produto->nome }}</label>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $produto->quantidade }} un. em estoque</p>
                        </div>
                        <select id="categoria-{{ $produto->id }}" name="categorias[{{ $produto->id }}]"
                            class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none sm:w-64 dark:border-gray-700 dark:bg-gray-950">
                            <option value="">Escolher depois</option>
                            @foreach ($categorias as $categoria)
                                <option value="{{ $categoria->id }}" @selected(old("categorias.{$produto->id}") == $categoria->id)>{{ $categoria->nome }}</option>
                            @endforeach
                        </select>
                    </li>
                @endforeach
            </ul>

            <div class="flex justify-end border-t border-gray-200 px-6 py-4 dark:border-gray-800">
                <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/30">
                    Salvar todos
                </button>
            </div>
        </form>
    </div>
@endsection
