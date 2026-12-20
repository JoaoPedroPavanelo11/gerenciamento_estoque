@extends('layouts.app')

@section('titulo', 'Histórico')

@use('App\Models\HistoricoProduto')

@php
    // Cor e texto da etiqueta de cada tipo de ação
    $etiquetas = [
        'cadastrado' => ['Cadastrado', 'etiqueta-ok'],
        'editado' => ['Editado', 'etiqueta-marca'],
        'excluido' => ['Excluído', 'etiqueta-esgotado'],
        'restaurado' => ['Restaurado', 'etiqueta-ok'],
        'excluido_definitivo' => ['Excluído de vez', 'etiqueta-esgotado'],
    ];
@endphp

@section('conteudo')

        <!-- Cabeçalho -->
        <div class="mb-8">
            <h2 class="titulo-pagina">Histórico</h2>
            <p class="mt-2 text-suave">
                Cadastros, edições e exclusões dos seus produtos. Só você vê essa página.
            </p>
        </div>

        <div class="flex flex-col gap-4">
            @forelse ($historico as $registro)
                @php([$textoEtiqueta, $corEtiqueta] = $etiquetas[$registro->acao])

                <article class="cartao">
                    <!-- Ação, produto e quando aconteceu -->
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="etiqueta {{ $corEtiqueta }}">{{ $textoEtiqueta }}</span>
                        <h3 class="text-lg font-medium">{{ $registro->produto_nome }}</h3>
                        <time datetime="{{ $registro->created_at->toIso8601String() }}"
                            class="ml-auto text-xs text-suave">{{ $registro->dataHora() }}</time>
                    </div>

                    @if ($registro->acao === 'editado')
                        {{-- Edição: so os campos que mudaram, com o antes e o depois lado a lado --}}
                        <table class="mt-4 w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs text-suave">
                                    <th class="w-32 pb-2 font-normal">Campo</th>
                                    <th class="pb-2 font-normal">Antes</th>
                                    <th class="pb-2 font-normal">Depois</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (HistoricoProduto::CAMPOS as $campo => $rotulo)
                                    @continue(! array_key_exists($campo, $registro->depois ?? []))
                                    <tr class="border-t border-linha align-top">
                                        <td class="py-2 text-suave">{{ $rotulo }}</td>
                                        <td class="py-2 pr-3 text-esgotado line-through">
                                            {{ HistoricoProduto::formatar($campo, $registro->antes[$campo] ?? null) }}
                                        </td>
                                        <td class="py-2 font-medium text-ok">
                                            {{ HistoricoProduto::formatar($campo, $registro->depois[$campo]) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        {{-- Cadastro e restauração mostram como o produto ficou; exclusão mostra como ele estava --}}
                        @php($dados = $registro->depois ?? $registro->antes)

                        <dl class="mt-4 grid grid-cols-[8rem_1fr] gap-x-3 gap-y-1.5 text-sm">
                            @foreach (HistoricoProduto::CAMPOS as $campo => $rotulo)
                                @continue($campo === 'nome') {{-- o nome ja aparece no titulo --}}
                                <dt class="text-suave">{{ $rotulo }}</dt>
                                <dd>{{ HistoricoProduto::formatar($campo, $dados[$campo] ?? null) }}</dd>
                            @endforeach
                        </dl>
                    @endif
                </article>
            @empty
                <p class="cartao text-center text-suave">
                    Nenhuma ação registrada ainda. Cadastre, edite ou exclua um produto e ela aparece aqui.
                </p>
            @endforelse
        </div>

        <!-- Paginação: 20 registros por página -->
        <div class="mt-6">
            {{ $historico->links() }}
        </div>

@endsection
