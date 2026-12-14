@php
    $numero = fn (int $valor) => number_format($valor, 0, ',', '.');
    $produtosTexto = fn (int $quantidade) => $quantidade === 1 ? 'produto' : 'produtos';
    $card = 'flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900';
    $rotulo = 'text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400';
@endphp

<section aria-label="Resumo do estoque" class="mb-8 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-2">

        <div class="{{ $card }}">
            <p class="{{ $rotulo }}">Estoque total</p>
            <p class="text-3xl font-medium">
                {{ $numero($resumo->totalProdutos) }}
                <span class="text-sm font-normal text-gray-500 dark:text-gray-400">{{ $produtosTexto($resumo->totalProdutos) }}</span>
            </p>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $numero($resumo->totalUnidades) }} unidades no total</p>
        </div>

        <div class="{{ $card }}">
            <div class="flex items-baseline justify-between">
                <p class="{{ $rotulo }}">Estoque baixo</p>
                @if ($resumo->porSituacao['baixo'] > 0)
                    <a href="{{ request()->fullUrlWithQuery(['situacao' => ['baixo']]) }}#produtos"
                        class="text-xs text-blue-600 hover:underline dark:text-blue-400">ver todos</a>
                @endif
            </div>
            <p class="text-3xl font-medium text-yellow-600 dark:text-yellow-400">
                {{ $numero($resumo->porSituacao['baixo']) }}
                <span class="text-sm font-normal text-gray-500 dark:text-gray-400">{{ $produtosTexto($resumo->porSituacao['baixo']) }}</span>
            </p>

            @if ($resumo->acabando->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">Nenhum produto com estoque baixo.</p>
            @else
                <ul class="flex flex-col gap-1 text-sm">
                    @foreach ($resumo->acabando as $produto)
                        <li class="flex items-center justify-between gap-2">
                            <span class="truncate">{{ $produto->nome }}</span>
                            <span class="flex shrink-0 items-center gap-3">
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $produto->quantidade }} un.</span>
                                @if ($ehDono)
                                    <a href="/produtos/{{ $produto->id }}/movimentacoes"
                                        class="text-xs text-blue-600 hover:underline dark:text-blue-400">Movimentar</a>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @foreach ([
            ['Entradas', $resumo->entradas, 'text-green-600 dark:text-green-400'],
            ['Saídas', $resumo->saidas, 'text-red-600 dark:text-red-400'],
        ] as [$titulo, $periodos, $cor])
            <div class="{{ $card }}">
                <p class="{{ $rotulo }}">{{ $titulo }} <span class="font-normal normal-case">(unidades)</span></p>
                <dl class="grid grid-cols-3 gap-2 text-center">
                    @foreach (['hoje' => 'Hoje', 'semana' => 'Semana', 'mes' => 'Mês'] as $periodo => $nome)
                        <div class="rounded-lg bg-gray-50 py-2 dark:bg-gray-950">
                            <dt class="text-xs text-gray-500 dark:text-gray-400">{{ $nome }}</dt>
                            <dd class="text-xl font-medium {{ $cor }}">{{ $numero($periodos[$periodo]) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endforeach

    </div>
</section>
