@extends('layouts.app')

@section('titulo', 'Editar produto')

@section('conteudo')
    <div class="mx-auto max-w-2xl">

        <!-- Cabeçalho -->
        <div class="mb-8">
            <a href="/produtos" class="voltar">&larr; Voltar para produtos</a>
            <h2 class="titulo-pagina mt-3">Editar produto</h2>
            <p class="mt-2 text-suave">
                Editando <strong class="font-medium text-tinta">{{ $produto->nome }}</strong>.
                Nada muda no estoque até você clicar em Salvar.
            </p>
        </div>

        <!-- Formulario HTML so envia GET ou POST. O @method('PUT') manda um campo escondido "_method"
             e o Laravel trata a requisição como PUT, caindo na rota PUT /produtos/{id} -->
        <form action="/produtos/{{ $produto->id }}" method="POST" enctype="multipart/form-data" class="cartao flex flex-col gap-6 !p-6 sm:!p-8">
            @csrf
            @method('PUT')

            <!-- Mesmos campos do cadastro, ja preenchidos com os dados atuais do produto -->
            @include('produtos.partials.campos', ['produto' => $produto])

            <!-- Botões ("Salvar" vem primeiro no HTML para o Enter acionar ele) -->
            <div class="flex flex-col gap-3 border-t border-linha pt-6 sm:flex-row-reverse sm:items-center">
                <button type="submit" class="botao">
                    Salvar alterações
                </button>
                <a href="/produtos" class="voltar justify-center sm:mr-auto">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    @include('produtos.partials.scripts')
@endpush
