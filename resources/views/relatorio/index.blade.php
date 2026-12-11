@extends('layouts.app')

@section('titulo', 'Gerar relatório')

@section('conteudo')

        <div class="mb-6">
            <h2 class="text-xl font-medium">Gerar relatório</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Escolha os produtos que vão para o PDF e envie para o seu cliente.</p>
        </div>

        @if (session('msg'))
            <p id="mensagem-sucesso" class="mb-6 rounded-md bg-green-50 p-3 text-sm text-green-800 transition-opacity duration-700 dark:bg-green-950 dark:text-green-300">
                {{ session('msg') }}
            </p>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-300">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            <!-- Produtos em estoque -->
            <section class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 font-medium">Produtos em estoque</h3>

                <ul class="flex flex-col divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($emEstoque as $produto)
                        @php $jaAdicionado = in_array($produto->id, $idsSelecionados); @endphp

                        <li class="flex items-center justify-between gap-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $produto->nome }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $produto->quantidade }} un.</p>
                            </div>

                            <form action="/produtos/relatorio/{{ $produto->id }}" method="POST">
                                @csrf
                                <button type="submit" title="{{ $jaAdicionado ? 'Já está no relatório' : 'Adicionar ao relatório' }}"
                                    aria-label="Adicionar {{ $produto->nome }} ao relatório"
                                    @class([
                                        'flex h-9 w-9 items-center justify-center rounded-full text-white',
                                        'bg-green-600 hover:bg-green-700' => ! $jaAdicionado,
                                        'bg-green-600/40' => $jaAdicionado,
                                    ])>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638l-3.96-3.71a.75.75 0 1 1 1.024-1.096l5.25 4.922a.75.75 0 0 1 0 1.268l-5.25 4.922a.75.75 0 1 1-1.024-1.096l3.96-3.71H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </form>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">Nenhum produto com estoque no momento.</li>
                    @endforelse
                </ul>
            </section>

            <!-- Produtos escolhidos + opções do PDF -->
            <section class="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between">
                    <h3 class="font-medium">Produtos no relatório</h3>

                    @if ($selecionados->isNotEmpty())
                        <form action="/produtos/relatorio" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-gray-500 hover:text-red-600 dark:text-gray-400">Limpar tudo</button>
                        </form>
                    @endif
                </div>

                <ul class="flex flex-col divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($selecionados as $produto)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <p class="truncate text-sm">{{ $produto->nome }}</p>

                            <div class="flex items-center gap-3">
                                <span class="text-sm font-medium">{{ $produto->quantidade }} un.</span>
                                <form action="/produtos/relatorio/{{ $produto->id }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Remover {{ $produto->nome }}"
                                        class="rounded-md px-2 py-1 text-xs text-red-600 hover:bg-red-50 dark:hover:bg-red-950">Remover</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">Clique na seta verde para adicionar produtos.</li>
                    @endforelse
                </ul>

                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-lg bg-gray-100 p-3 dark:bg-gray-800">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Total de produtos</p>
                        <p class="text-lg font-medium">{{ $selecionados->count() }}</p>
                    </div>
                    <div class="rounded-lg bg-gray-100 p-3 dark:bg-gray-800">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Total de unidades</p>
                        <p class="text-lg font-medium">{{ $totalUnidades }}</p>
                    </div>
                </div>

                <form action="/produtos/relatorio/pdf" method="POST" class="flex flex-col gap-3 border-t border-gray-200 pt-4 dark:border-gray-800">
                    @csrf

                    @php
                        $campo = 'rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-950';
                        $rotulo = 'text-xs text-gray-500 dark:text-gray-400';
                    @endphp

                    <div class="flex flex-col gap-1">
                        <label for="nome_arquivo" class="{{ $rotulo }}">Nome do arquivo</label>
                        <input type="text" id="nome_arquivo" name="nome_arquivo" maxlength="60" value="{{ old('nome_arquivo') }}"
                            placeholder="relatorio-estoque-{{ now(\App\Models\HistoricoProduto::FUSO)->format('d-m-Y') }}" class="{{ $campo }}">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="cliente" class="{{ $rotulo }}">Nome do cliente (opcional)</label>
                        <input type="text" id="cliente" name="cliente" maxlength="80" value="{{ old('cliente') }}" class="{{ $campo }}">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="titulo" class="{{ $rotulo }}">Título do relatório</label>
                        <input type="text" id="titulo" name="titulo" maxlength="80" value="{{ old('titulo') }}"
                            placeholder="Relatório de Estoque" class="{{ $campo }}">
                    </div>

                    <div class="flex flex-col gap-1">
                        <label for="observacao" class="{{ $rotulo }}">Observação (opcional)</label>
                        <textarea id="observacao" name="observacao" rows="2" maxlength="300" class="{{ $campo }}">{{ old('observacao') }}</textarea>
                    </div>

                    <button type="submit" @disabled($selecionados->isEmpty())
                        class="rounded-md bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Gerar PDF
                    </button>
                </form>
            </section>
        </div>
@endsection

@push('scripts')
    <script>
        const mensagemSucesso = document.getElementById('mensagem-sucesso');

        if (mensagemSucesso) {
            setTimeout(() => {
                mensagemSucesso.classList.add('opacity-0');
                setTimeout(() => mensagemSucesso.remove(), 700);
            }, 5000);
        }
    </script>
@endpush
