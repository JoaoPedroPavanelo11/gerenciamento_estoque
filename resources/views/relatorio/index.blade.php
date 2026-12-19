@extends('layouts.app')

@section('titulo', 'Gerar relatório')

@section('conteudo')

        <div class="mb-8">
            <h2 class="titulo-pagina">Gerar relatório</h2>
            <p class="mt-2 text-suave">Escolha os produtos que vão para o PDF e envie para o seu cliente.</p>
        </div>

        @if (session('msg'))
            <p id="mensagem-sucesso" class="sucesso mb-6 transition-opacity duration-700">
                {{ session('msg') }}
            </p>
        @endif

        @if ($errors->any())
            <div class="falha mb-6">
                @foreach ($errors->all() as $erro)
                    <p>{{ $erro }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

            <!-- Produtos em estoque -->
            <section class="cartao !p-6">
                <h3 class="titulo mb-3 text-[1.9rem]">Produtos em estoque</h3>

                <ul class="flex flex-col divide-y divide-linha">
                    @forelse ($emEstoque as $produto)
                        @php $jaAdicionado = in_array($produto->id, $idsSelecionados); @endphp

                        <li class="flex items-center justify-between gap-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $produto->nome }}</p>
                                <p class="text-xs text-suave">{{ $produto->quantidade }} un.</p>
                            </div>

                            <form action="/produtos/relatorio/{{ $produto->id }}" method="POST">
                                @csrf
                                <button type="submit" title="{{ $jaAdicionado ? 'Já está no relatório' : 'Adicionar ao relatório' }}"
                                    aria-label="Adicionar {{ $produto->nome }} ao relatório"
                                    @class([
                                        'grid size-11 place-items-center rounded-full bg-marca text-sobre-marca transition',
                                        'hover:-translate-y-px hover:brightness-110 active:scale-95' => ! $jaAdicionado,
                                        'opacity-40' => $jaAdicionado,
                                    ])>
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5">
                                        <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638l-3.96-3.71a.75.75 0 1 1 1.024-1.096l5.25 4.922a.75.75 0 0 1 0 1.268l-5.25 4.922a.75.75 0 1 1-1.024-1.096l3.96-3.71H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                                    </svg>
                                </button>
                            </form>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-suave">Nenhum produto com estoque no momento.</li>
                    @endforelse
                </ul>
            </section>

            <!-- Produtos escolhidos + opções do PDF -->
            <section class="cartao flex flex-col gap-4 !p-6">
                <div class="flex items-center justify-between">
                    <h3 class="titulo text-[1.9rem]">Produtos no relatório</h3>

                    @if ($selecionados->isNotEmpty())
                        <form action="/produtos/relatorio" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-8 text-sm text-suave transition hover:text-esgotado">Limpar tudo</button>
                        </form>
                    @endif
                </div>

                <ul class="flex flex-col divide-y divide-linha">
                    @forelse ($selecionados as $produto)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <p class="truncate text-sm">{{ $produto->nome }}</p>

                            <div class="flex items-center gap-3">
                                <span class="text-sm font-medium">{{ $produto->quantidade }} un.</span>
                                <form action="/produtos/relatorio/{{ $produto->id }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Remover {{ $produto->nome }}"
                                        class="min-h-8 rounded-full px-3 text-xs text-esgotado transition hover:bg-esgotado/10">Remover</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-suave">Clique na seta verde para adicionar produtos.</li>
                    @endforelse
                </ul>

                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-fundo p-4">
                        <p class="text-xs text-suave">Total de produtos</p>
                        <p class="titulo text-[2rem] leading-none mt-1">{{ $selecionados->count() }}</p>
                    </div>
                    <div class="rounded-2xl bg-fundo p-4">
                        <p class="text-xs text-suave">Total de unidades</p>
                        <p class="titulo text-[2rem] leading-none mt-1">{{ $totalUnidades }}</p>
                    </div>
                </div>

                <form action="/produtos/relatorio/pdf" method="POST" class="flex flex-col gap-4 border-t border-linha pt-5">
                    @csrf

                    @php
                        $campo = 'campo';
                        $rotulo = 'rotulo';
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
                        class="botao">
                        Gerar PDF
                    </button>
                </form>
            </section>
        </div>

        @if ($relatorios->isNotEmpty())
            <section class="cartao mt-6 !p-6">
                <h3 class="titulo mb-3 text-[1.9rem]">Relatórios gerados</h3>

                <ul class="flex flex-col divide-y divide-linha">
                    @foreach ($relatorios as $relatorio)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">{{ $relatorio->nome_arquivo }}.pdf</p>
                                <p class="text-xs text-suave">
                                    {{ count($relatorio->itens) }} {{ count($relatorio->itens) === 1 ? 'produto' : 'produtos' }}
                                    · pedido em {{ $relatorio->created_at->timezone(\App\Models\HistoricoProduto::FUSO)->format('d/m/Y H:i') }}
                                </p>
                            </div>

                            @switch($relatorio->status)
                                @case(\App\Models\Relatorio::PRONTO)
                                    <a href="/produtos/relatorio/{{ $relatorio->id }}/baixar" class="botao botao-p">Baixar</a>
                                    @break
                                @case(\App\Models\Relatorio::FALHOU)
                                    <span class="etiqueta etiqueta-esgotado">Falhou, gere de novo</span>
                                    @break
                                @default
                                    <span class="etiqueta etiqueta-baixo" data-relatorio-pendente="{{ $relatorio->id }}">Gerando...</span>
                            @endswitch
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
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

        // Enquanto tiver PDF na fila, pergunta o status a cada 3 segundos e recarrega quando mudar
        const pendentes = document.querySelectorAll('[data-relatorio-pendente]');

        if (pendentes.length > 0) {
            const intervalo = setInterval(async () => {
                for (const pendente of pendentes) {
                    const resposta = await fetch(`/produtos/relatorio/${pendente.dataset.relatorioPendente}/status`);
                    const { status } = await resposta.json();

                    if (status !== 'pendente') {
                        clearInterval(intervalo);
                        location.reload();
                        return;
                    }
                }
            }, 3000);
        }
    </script>
@endpush
