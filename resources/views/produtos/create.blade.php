@extends('layouts.app')

@section('titulo', 'Novo produto')

@section('conteudo')
    <div class="mx-auto max-w-2xl">

        <!-- Cabeçalho -->
        <div class="mb-8">
            <a href="/produtos" class="voltar">&larr; Voltar para produtos</a>
            <h2 class="titulo-pagina mt-3">Novo produto</h2>
            <p class="mt-2 text-suave">Preencha os dados abaixo. Os campos com * são obrigatórios.</p>
        </div>

        <!-- Mensagem de sucesso (aparece quando usa "Salvar e cadastrar outro") -->
        @if (session('msg'))
            <p class="sucesso mb-6">
                {{ session('msg') }}
            </p>
        @endif

        <form action="/produtos" method="POST" enctype="multipart/form-data" class="cartao flex flex-col gap-6 !p-6 sm:!p-8">
            @csrf

            <!-- Campos compartilhados com a edição. No cadastro ainda nao existe produto, por isso null -->
            @include('produtos.partials.campos', ['produto' => null])

            <!-- Botões
                 "Salvar" vem primeiro no HTML: é ele que o Enter aciona.
                 O sm:flex-row-reverse só inverte a ordem na tela, para o botão principal ficar na direita. -->
            <div class="flex flex-col gap-3 border-t border-linha pt-6 sm:flex-row-reverse sm:items-center">
                <button type="submit" name="acao" value="salvar" class="botao">
                    Salvar
                </button>
                <button type="submit" name="acao" value="salvar_e_novo" class="botao-contorno">
                    Salvar e cadastrar outro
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
