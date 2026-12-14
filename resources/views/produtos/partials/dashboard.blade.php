@php
    $numero = fn (int $valor) => number_format($valor, 0, ',', '.');
    $produtosTexto = fn (int $quantidade) => $quantidade === 1 ? 'produto' : 'produtos';
    $card = 'flex flex-col gap-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900';
    $rotulo = 'text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400';

    $fatias = collect([
        ['situacao' => 'em_estoque', 'nome' => 'Em estoque', 'cor' => '#16a34a'],
        ['situacao' => 'baixo', 'nome' => 'Estoque baixo', 'cor' => '#eab308'],
        ['situacao' => 'esgotado', 'nome' => 'Esgotado', 'cor' => '#dc2626'],
    ])->map(fn (array $fatia) => $fatia + [
        'quantidade' => $resumo->porSituacao[$fatia['situacao']],
        'url' => request()->fullUrlWithQuery(['situacao' => [$fatia['situacao']]]) . '#produtos',
    ]);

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

    <div class="{{ $card }}">
        <p class="{{ $rotulo }}">Situação do estoque</p>

        @if ($resumo->totalProdutos === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">Cadastre produtos para ver o gráfico.</p>
        @else
            <div class="mx-auto w-full max-w-60">
                <canvas id="grafico-situacao" data-fatias="{{ $fatias->values()->toJson() }}" role="img"
                    aria-label="Gráfico de pizza com a situação dos produtos"></canvas>
            </div>

            <ul class="flex flex-col gap-1 text-sm">
                @foreach ($fatias as $fatia)
                    <li>
                        <a href="{{ $fatia['url'] }}" @class([
                            'flex items-center gap-2 rounded-md px-2 py-1 hover:bg-gray-100 dark:hover:bg-gray-800',
                            'bg-gray-100 font-medium dark:bg-gray-800' => $situacao === [$fatia['situacao']],
                        ])>
                            <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $fatia['cor'] }}"></span>
                            <span>{{ $fatia['nome'] }}</span>
                            <span class="ml-auto text-gray-500 dark:text-gray-400">
                                {{ $fatia['quantidade'] }} · {{ round($fatia['quantidade'] / $resumo->totalProdutos * 100) }}%
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <p class="text-xs text-gray-500 dark:text-gray-400">Clique numa fatia para filtrar a lista.</p>
        @endif
    </div>
</section>

@if ($resumo->porCategoria->isNotEmpty())
    <section aria-label="Produtos por categoria" class="{{ $card }} mb-8">
        <div class="flex items-baseline justify-between">
            <p class="{{ $rotulo }}">Produtos por categoria</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">Clique para filtrar a lista</p>
        </div>

        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
            @foreach ($resumo->porCategoria as $item)
                <li>
                    <a href="{{ request()->fullUrlWithQuery(['categoria' => [$item['slug']]]) }}#produtos" @class([
                        'flex h-full flex-col justify-between gap-1 rounded-lg border px-3 py-2 transition hover:border-blue-500',
                        'border-gray-200 bg-gray-50 dark:border-gray-800 dark:bg-gray-950' => $categoria !== [$item['slug']],
                        'border-blue-500 bg-blue-50 dark:bg-blue-950/40' => $categoria === [$item['slug']],
                        'border-dashed text-gray-500 dark:text-gray-400' => $item['slug'] === \App\Models\Categoria::SEM_CATEGORIA,
                    ])>
                        <span class="truncate text-sm">{{ $item['nome'] }}</span>
                        <span class="text-xl font-medium">
                            {{ $numero($item['quantidade']) }}
                            <span class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ $produtosTexto($item['quantidade']) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
