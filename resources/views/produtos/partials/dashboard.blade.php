@php
    $numero = fn (int $valor) => number_format($valor, 0, ',', '.');
    $produtosTexto = fn (int $quantidade) => $quantidade === 1 ? 'produto' : 'produtos';
    $card = 'cartao flex flex-col gap-3';
    $rotulo = 'cartao-titulo';

    // Cores das fatias: as mesmas do sistema (verde, âmbar e vermelho), legíveis no claro e no escuro
    $fatias = collect([
        ['situacao' => 'em_estoque', 'nome' => 'Em estoque', 'cor' => '#2f9467'],
        ['situacao' => 'baixo', 'nome' => 'Estoque baixo', 'cor' => '#d39a2c'],
        ['situacao' => 'esgotado', 'nome' => 'Esgotado', 'cor' => '#cf4a3d'],
    ])->map(fn (array $fatia) => $fatia + [
        'quantidade' => $resumo->porSituacao[$fatia['situacao']],
        'url' => request()->fullUrlWithQuery(['situacao' => [$fatia['situacao']]]) . '#produtos',
    ]);

@endphp

<section aria-label="Resumo do estoque" class="mb-10 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:col-span-2">

        <div class="{{ $card }}">
            <p class="{{ $rotulo }}">Estoque total</p>
            <p class="titulo text-[3.2rem] leading-none">
                {{ $numero($resumo->totalProdutos) }}
                <span class="font-sans text-sm text-suave">{{ $produtosTexto($resumo->totalProdutos) }}</span>
            </p>
            <p class="text-sm text-suave">{{ $numero($resumo->totalUnidades) }} unidades no total</p>
        </div>

        <div class="{{ $card }}">
            <div class="flex items-baseline justify-between">
                <p class="{{ $rotulo }}">Estoque baixo</p>
                @if ($resumo->porSituacao['baixo'] > 0)
                    <a href="{{ request()->fullUrlWithQuery(['situacao' => ['baixo']]) }}#produtos" class="link text-sm">ver todos</a>
                @endif
            </div>
            <p class="titulo text-[3.2rem] leading-none text-baixo">
                {{ $numero($resumo->porSituacao['baixo']) }}
                <span class="font-sans text-sm text-suave">{{ $produtosTexto($resumo->porSituacao['baixo']) }}</span>
            </p>

            @if ($resumo->acabando->isEmpty())
                <p class="text-sm text-suave">Nenhum produto com estoque baixo.</p>
            @else
                <ul class="flex flex-col divide-y divide-linha text-sm">
                    @foreach ($resumo->acabando as $produto)
                        <li class="flex min-h-9 items-center justify-between gap-2">
                            <span class="truncate">{{ $produto->nome }}</span>
                            <span class="flex shrink-0 items-center gap-3">
                                <span class="text-xs text-suave">{{ $produto->quantidade }} un. · mín. {{ $produto->estoque_minimo }}</span>
                                @if ($ehDono)
                                    <a href="/produtos/{{ $produto->id }}/movimentacoes" class="link text-xs">Movimentar</a>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @foreach ([
            ['Entradas', $resumo->entradas, 'text-ok'],
            ['Saídas', $resumo->saidas, 'text-esgotado'],
        ] as [$titulo, $periodos, $cor])
            <div class="{{ $card }}">
                <p class="{{ $rotulo }}">{{ $titulo }} <span class="font-normal normal-case tracking-normal">(unidades)</span></p>
                <dl class="grid grid-cols-3 gap-2 text-center">
                    @foreach (['hoje' => 'Hoje', 'semana' => 'Semana', 'mes' => 'Mês'] as $periodo => $nome)
                        <div class="rounded-2xl bg-fundo py-3">
                            <dt class="text-xs text-suave">{{ $nome }}</dt>
                            <dd class="titulo mt-1 text-[1.9rem] leading-none {{ $cor }}">{{ $numero($periodos[$periodo]) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endforeach

    </div>

    <div class="{{ $card }}">
        <p class="{{ $rotulo }}">Situação do estoque</p>

        @if ($resumo->totalProdutos === 0)
            <p class="text-sm text-suave">Cadastre produtos para ver o gráfico.</p>
        @else
            <div class="mx-auto w-full max-w-56">
                <canvas id="grafico-situacao" data-fatias="{{ $fatias->values()->toJson() }}" role="img"
                    aria-label="Gráfico de pizza com a situação dos produtos"></canvas>
            </div>

            <ul class="flex flex-col gap-1 text-sm">
                @foreach ($fatias as $fatia)
                    <li>
                        <a href="{{ $fatia['url'] }}" @class([
                            'flex min-h-10 items-center gap-2 rounded-full px-3 transition hover:bg-fundo',
                            'bg-marca/10 font-medium' => $situacao === [$fatia['situacao']],
                        ])>
                            <span class="size-3 shrink-0 rounded-full" style="background-color: {{ $fatia['cor'] }}"></span>
                            <span>{{ $fatia['nome'] }}</span>
                            <span class="ml-auto text-suave">
                                {{ $fatia['quantidade'] }} · {{ round($fatia['quantidade'] / $resumo->totalProdutos * 100) }}%
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <p class="text-xs text-suave">Clique numa fatia para filtrar a lista.</p>
        @endif
    </div>
</section>

@if ($resumo->porCategoria->isNotEmpty())
    <section aria-label="Produtos por categoria" class="{{ $card }} mb-10">
        <div class="flex items-baseline justify-between">
            <p class="{{ $rotulo }}">Produtos por categoria</p>
            <p class="text-xs text-suave">Clique para filtrar a lista</p>
        </div>

        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-5">
            @foreach ($resumo->porCategoria as $item)
                <li>
                    <a href="{{ request()->fullUrlWithQuery(['categoria' => [$item['slug']]]) }}#produtos" @class([
                        'flex h-full flex-col justify-between gap-1 rounded-2xl border px-4 py-3 transition hover:-translate-y-0.5 hover:border-marca',
                        'border-linha bg-fundo' => $categoria !== [$item['slug']],
                        'border-marca bg-marca/10' => $categoria === [$item['slug']],
                        'border-dashed text-suave' => $item['slug'] === \App\Models\Categoria::SEM_CATEGORIA,
                    ])>
                        <span class="truncate text-sm">{{ $item['nome'] }}</span>
                        <span class="titulo text-[1.8rem] leading-none">
                            {{ $numero($item['quantidade']) }}
                            <span class="font-sans text-xs text-suave">{{ $produtosTexto($item['quantidade']) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
