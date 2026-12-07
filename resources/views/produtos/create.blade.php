@extends('layouts.app')

@section('titulo', 'Novo produto')

@section('conteudo')
    <div class="mx-auto max-w-2xl">

        <!-- Cabeçalho -->
        <div class="mb-6">
            <a href="/produtos" class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                &larr; Voltar para produtos
            </a>
            <h2 class="mt-2 text-xl font-medium">Novo produto</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Preencha os dados abaixo. Os campos com * são obrigatórios.</p>
        </div>

        <!-- Mensagem de sucesso (aparece quando usa "Salvar e cadastrar outro") -->
        @if (session('msg'))
            <p class="mb-6 rounded-xl bg-green-50 p-4 text-sm text-green-800 dark:bg-green-950 dark:text-green-300">
                {{ session('msg') }}
            </p>
        @endif

        <form action="/produtos" method="POST"
            class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            @csrf

            <!-- Campos compartilhados com a edição. No cadastro ainda nao existe produto, por isso null -->
            @include('produtos.partials.campos', ['produto' => null])

            <!-- Botões
                 "Salvar" vem primeiro no HTML: é ele que o Enter aciona.
                 O sm:flex-row-reverse só inverte a ordem na tela, para o botão principal ficar na direita. -->
            <div class="flex flex-col gap-3 border-t border-gray-200 pt-6 sm:flex-row-reverse sm:items-center dark:border-gray-800">
                <button type="submit" name="acao" value="salvar"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/30">
                    Salvar
                </button>
                <button type="submit" name="acao" value="salvar_e_novo"
                    class="rounded-xl border border-gray-300 px-5 py-2.5 text-sm font-medium transition hover:bg-gray-100 focus:outline-none focus:ring-4 focus:ring-gray-500/20 dark:border-gray-700 dark:hover:bg-gray-800">
                    Salvar e cadastrar outro
                </button>
                <a href="/produtos"
                    class="rounded-xl px-5 py-2.5 text-center text-sm text-gray-500 hover:text-gray-900 sm:mr-auto dark:text-gray-400 dark:hover:text-gray-100">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    @include('produtos.partials.scripts')
@endpush
