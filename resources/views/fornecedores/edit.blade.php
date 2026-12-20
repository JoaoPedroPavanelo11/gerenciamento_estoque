@extends('layouts.app')

@section('titulo', 'Editar fornecedor')

@section('conteudo')
    <div class="mx-auto max-w-2xl">
        <div class="mb-8">
            <a href="/fornecedores" class="voltar">&larr; Voltar para fornecedores</a>
            <h2 class="titulo-pagina mt-3">Editar fornecedor</h2>
        </div>

        <form action="/fornecedores/{{ $fornecedor->id }}" method="POST" class="cartao flex flex-col gap-6 !p-6 sm:!p-8">
            @csrf
            @method('PUT')

            @include('fornecedores.campos', ['fornecedor' => $fornecedor])

            <div class="flex flex-col gap-3 border-t border-linha pt-6 sm:flex-row-reverse sm:items-center">
                <button type="submit" class="botao">Salvar alterações</button>
                <a href="/fornecedores" class="voltar justify-center sm:mr-auto">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
