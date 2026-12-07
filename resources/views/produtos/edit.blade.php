@extends('layouts.app')

@section('titulo', 'Editar produto')

@section('conteudo')
    <div class="mx-auto max-w-2xl">

        <!-- Cabeçalho -->
        <div class="mb-6">
            <a href="/produtos" class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">
                &larr; Voltar para produtos
            </a>
            <h2 class="mt-2 text-xl font-medium">Editar produto</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Editando <strong class="font-medium text-gray-900 dark:text-gray-100">{{ $produto->nome }}</strong>.
                Nada muda no estoque até você clicar em Salvar.
            </p>
        </div>

        <!-- Formulario HTML so envia GET ou POST. O @method('PUT') manda um campo escondido "_method"
             e o Laravel trata a requisição como PUT, caindo na rota PUT /produtos/{id} -->
        <form action="/produtos/{{ $produto->id }}" method="POST"
            class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            @csrf
            @method('PUT')

            <!-- Mesmos campos do cadastro, ja preenchidos com os dados atuais do produto -->
            @include('produtos.partials.campos', ['produto' => $produto])

            <!-- Botões ("Salvar" vem primeiro no HTML para o Enter acionar ele) -->
            <div class="flex flex-col gap-3 border-t border-gray-200 pt-6 sm:flex-row-reverse sm:items-center dark:border-gray-800">
                <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/30">
                    Salvar alterações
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
