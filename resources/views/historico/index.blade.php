@extends('layouts.app')

@section('titulo', 'Histórico')

@use('App\Models\HistoricoProduto')

@php
    // Cor e texto da etiqueta de cada tipo de ação
    $etiquetas = [
        'cadastrado' => ['Cadastrado', 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300'],
        'editado' => ['Editado', 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300'],
        'excluido' => ['Excluído', 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300'],
    ];
@endphp

@section('conteudo')

        <!-- Cabeçalho -->
        <div class="mb-6">
            <h2 class="text-xl font-medium">Histórico</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Cadastros, edições e exclusões dos seus produtos. Só você vê essa página.
            </p>
        </div>

        <div class="flex flex-col gap-4">
            @forelse ($historico as $registro)
                @php([$textoEtiqueta, $corEtiqueta] = $etiquetas[$registro->acao])

                <article class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <!-- Ação, produto e quando aconteceu -->
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $corEtiqueta }}">{{ $textoEtiqueta }}</span>
                        <h3 class="font-medium">{{ $registro->produto_nome }}</h3>
                        <time datetime="{{ $registro->created_at->toIso8601String() }}"
                            class="ml-auto text-xs text-gray-500 dark:text-gray-400">{{ $registro->dataHora() }}</time>
                    </div>

                    @if ($registro->acao === 'editado')
                        {{-- Edição: so os campos que mudaram, com o antes e o depois lado a lado --}}
                        <table class="mt-3 w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-gray-500 dark:text-gray-400">
                                    <th class="w-32 pb-1 font-normal">Campo</th>
                                    <th class="pb-1 font-normal">Antes</th>
                                    <th class="pb-1 font-normal">Depois</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (HistoricoProduto::CAMPOS as $campo => $rotulo)
                                    @continue(! array_key_exists($campo, $registro->depois ?? []))
                                    <tr class="border-t border-gray-100 align-top dark:border-gray-800">
                                        <td class="py-1.5 text-gray-500 dark:text-gray-400">{{ $rotulo }}</td>
                                        <td class="py-1.5 pr-3 text-red-700 line-through dark:text-red-400">
                                            {{ HistoricoProduto::formatar($campo, $registro->antes[$campo] ?? null) }}
                                        </td>
                                        <td class="py-1.5 text-green-700 dark:text-green-400">
                                            {{ HistoricoProduto::formatar($campo, $registro->depois[$campo]) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        {{-- Cadastro mostra como o produto foi criado; exclusão mostra como ele estava ao ser apagado --}}
                        @php($dados = $registro->acao === 'cadastrado' ? $registro->depois : $registro->antes)

                        <dl class="mt-3 grid grid-cols-[8rem_1fr] gap-x-3 gap-y-1 text-sm">
                            @foreach (HistoricoProduto::CAMPOS as $campo => $rotulo)
                                @continue($campo === 'nome') {{-- o nome ja aparece no titulo --}}
                                <dt class="text-gray-500 dark:text-gray-400">{{ $rotulo }}</dt>
                                <dd>{{ HistoricoProduto::formatar($campo, $dados[$campo] ?? null) }}</dd>
                            @endforeach
                        </dl>
                    @endif
                </article>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Nenhuma ação registrada ainda. Cadastre, edite ou exclua um produto e ela aparece aqui.
                </p>
            @endforelse
        </div>

        <!-- Paginação: 20 registros por página -->
        <div class="mt-6">
            {{ $historico->links() }}
        </div>

@endsection
