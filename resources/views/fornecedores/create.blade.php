@extends('layouts.app')

@section('titulo', 'Novo fornecedor')

@section('conteudo')
    <div class="mx-auto max-w-2xl">
        <div class="mb-8">
            <a href="/fornecedores" class="voltar">&larr; Voltar para fornecedores</a>
            <h2 class="titulo-pagina mt-3">Novo fornecedor</h2>
            <p class="mt-2 text-suave">Só o nome é obrigatório.</p>
        </div>

        <form action="/fornecedores" method="POST" class="cartao flex flex-col gap-6 !p-6 sm:!p-8">
            @csrf

            @include('fornecedores.campos', ['fornecedor' => null])

            <div class="flex flex-col gap-3 border-t border-linha pt-6 sm:flex-row-reverse sm:items-center">
                <button type="submit" class="botao">Salvar</button>
                <a href="/fornecedores" class="voltar justify-center sm:mr-auto">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
