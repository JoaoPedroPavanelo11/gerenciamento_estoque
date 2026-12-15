@extends('layouts.app')

@section('titulo', 'Movimentar ' . $produto->nome)

@use('App\Models\HistoricoProduto')

@php
    $dinheiro = fn ($valor) => 'R$ ' . number_format((float) $valor, 2, ',', '.');
    $campo = 'campo';
    $rotulo = 'rotulo';
    $tipoAtual = old('tipo', 'entrada');
@endphp

@section('conteudo')

        <div class="mb-8">
            <a href="/produtos" class="voltar">&larr; Voltar para produtos</a>
            <h2 class="titulo-pagina mt-3">{{ $produto->nome }}</h2>
            <p class="mt-2 text-suave">Entradas, saídas e ajustes do estoque desse produto.</p>
        </div>

        @if (session('msg'))
            <p id="mensagem-sucesso" class="sucesso mb-6 transition-opacity duration-700">
                {{ session('msg') }}
            </p>
        @endif

        @if ($produto->custo_pendente)
            <div class="aviso mb-6 !p-5">
                <h3 class="font-medium">Informe o custo deste produto</h3>
                <p class="mt-1 text-sm text-suave">
                    As {{ $produto->quantidade }} un. em estoque entraram antes do custo ser obrigatório e estão com custo R$ 0,00.
                    Enquanto isso não for corrigido, o lucro das vendas aparece maior do que é.
                </p>

                <form action="/produtos/{{ $produto->id }}/custo" method="POST" class="mt-4 flex flex-wrap items-start gap-2">
                    @csrf
                    @method('PUT')
                    <div class="flex flex-col gap-1">
                        <label for="custo" class="sr-only">Custo por unidade</label>
                        <input type="text" id="custo" name="custo" value="{{ old('custo') }}" inputmode="decimal" autocomplete="off"
                            placeholder="Custo por unidade (ex: 10,50)" required class="{{ $campo }} sm:w-64">
                        @error('custo', 'custo')
                            <p class="texto-erro">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="botao">Salvar custo</button>
                </form>
            </div>
        @endif

        <!-- Resumo -->
        <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="cartao">
                <p class="cartao-titulo">Em estoque</p>
                <p class="titulo mt-2 text-[2.6rem] leading-none">{{ $produto->quantidade }} <span class="font-sans text-sm text-suave">un.</span></p>
            </div>
            <div class="cartao">
                <p class="cartao-titulo">Custo médio</p>
                <p class="titulo mt-2 text-[2.6rem] leading-none">{{ $dinheiro($produto->custo_medio) }}</p>
            </div>
            <div class="cartao">
                <p class="cartao-titulo">Lucro com vendas</p>
                <p @class(['titulo mt-2 text-[2.6rem] leading-none', 'text-esgotado' => $lucroTotal < 0])>{{ $dinheiro($lucroTotal) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[380px_1fr]">

            <!-- Nova movimentação -->
            <form action="/produtos/{{ $produto->id }}/movimentacoes" method="POST" class="cartao flex h-fit flex-col gap-4 !p-6">
                @csrf

                <h3 class="titulo text-[1.9rem]">Nova movimentação</h3>

                <!-- Tipo: os campos abaixo mudam conforme a escolha -->
                <div class="grid grid-cols-3 gap-1 rounded-full border border-linha p-1 text-sm">
                    @foreach (['entrada' => 'Entrada', 'saida' => 'Saída', 'ajuste' => 'Ajuste'] as $valor => $texto)
                        <label class="cursor-pointer">
                            <input type="radio" name="tipo" value="{{ $valor }}" class="peer sr-only" @checked($tipoAtual === $valor)>
                            <span class="flex min-h-10 items-center justify-center rounded-full text-suave transition peer-checked:bg-marca peer-checked:font-medium peer-checked:text-sobre-marca peer-focus-visible:outline-2 peer-focus-visible:outline-marca">{{ $texto }}</span>
                        </label>
                    @endforeach
                </div>

                @if ($errors->any())
                    <div class="falha">
                        @foreach ($errors->all() as $erro)
                            <p>{{ $erro }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col gap-1.5">
                    <label for="quantidade" class="{{ $rotulo }}" data-texto-ajuste="Quantidade contada na prateleira" data-texto-padrao="Quantidade">Quantidade</label>
                    <input type="number" id="quantidade" name="quantidade" min="0" step="1" required value="{{ old('quantidade') }}" class="{{ $campo }}">
                    <p data-so="ajuste" class="text-xs text-suave">
                        Digite o total que você contou. O sistema calcula a diferença para os {{ $produto->quantidade }} un. atuais.
                    </p>
                </div>

                <div data-so="entrada" class="flex flex-col gap-1.5">
                    <label for="motivo_entrada" class="{{ $rotulo }}">Motivo</label>
                    <select id="motivo_entrada" name="motivo" class="{{ $campo }}">
                        @foreach ($motivosEntrada as $chave => $nome)
                            <option value="{{ $chave }}" @selected(old('motivo') === $chave)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div data-so="saida" class="flex flex-col gap-1.5">
                    <label for="motivo_saida" class="{{ $rotulo }}">Motivo</label>
                    <select id="motivo_saida" name="motivo" class="{{ $campo }}">
                        @foreach ($motivosSaida as $chave => $nome)
                            <option value="{{ $chave }}" @selected(old('motivo') === $chave)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div data-so="entrada" class="flex flex-col gap-1.5">
                    <label for="custo_unitario" class="{{ $rotulo }}">Custo por unidade (opcional)</label>
                    <input type="text" id="custo_unitario" name="custo_unitario" inputmode="decimal" placeholder="0,00" value="{{ old('custo_unitario') }}" class="{{ $campo }}">
                    <p class="text-xs text-suave">Quanto você pagou. Entra no cálculo do custo médio.</p>
                </div>

                <div data-so="saida" class="flex flex-col gap-1.5">
                    <label for="valor_unitario" class="{{ $rotulo }}">Valor de venda por unidade (opcional)</label>
                    <input type="text" id="valor_unitario" name="valor_unitario" inputmode="decimal" placeholder="{{ number_format($produto->preco, 2, ',', '.') }}" value="{{ old('valor_unitario') }}" class="{{ $campo }}">
                    <p class="text-xs text-suave">Preenchendo, o sistema calcula o lucro da venda.</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="observacao" class="{{ $rotulo }}">Observação (opcional)</label>
                    <input type="text" id="observacao" name="observacao" maxlength="255" value="{{ old('observacao') }}" class="{{ $campo }}">
                </div>

                <button type="submit" class="botao mt-1">Registrar</button>
            </form>

            <!-- Extrato -->
            <section class="cartao min-w-0 !p-6">
                <h3 class="titulo mb-4 text-[1.9rem]">Extrato</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-linha text-left text-xs text-suave">
                                <th class="pb-3 font-normal">Data</th>
                                <th class="pb-3 font-normal">Movimento</th>
                                <th class="pb-3 text-right font-normal">Qtd.</th>
                                <th class="pb-3 text-right font-normal">Saldo</th>
                                <th class="pb-3 text-right font-normal">Custo un.</th>
                                <th class="pb-3 text-right font-normal">Venda un.</th>
                                <th class="pb-3 text-right font-normal">Lucro</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($extrato as $mov)
                                <tr class="border-b border-linha align-top transition hover:bg-fundo">
                                    <td class="py-3 pr-3 whitespace-nowrap text-suave">
                                        {{ $mov->created_at->timezone(HistoricoProduto::FUSO)->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-3 pr-3">
                                        <span @class(['etiqueta', 'etiqueta-ok' => $mov->ehEntrada(), 'etiqueta-esgotado' => ! $mov->ehEntrada()])>{{ $mov->nomeDoMotivo() }}</span>
                                        @if ($mov->observacao)
                                            <p class="mt-1 text-xs text-suave">{{ $mov->observacao }}</p>
                                        @endif
                                    </td>
                                    <td @class([
                                        'py-3 text-right font-medium whitespace-nowrap tabular-nums',
                                        'text-ok' => $mov->ehEntrada(),
                                        'text-esgotado' => ! $mov->ehEntrada(),
                                    ])>{{ $mov->ehEntrada() ? '+' : '−' }}{{ $mov->quantidade }}</td>
                                    <td class="py-3 text-right whitespace-nowrap text-suave tabular-nums">
                                        {{ $mov->saldo_anterior }} &rarr; <span class="text-tinta">{{ $mov->saldo_posterior }}</span>
                                    </td>
                                    <td class="py-3 text-right whitespace-nowrap tabular-nums">{{ $dinheiro($mov->custo_unitario) }}</td>
                                    <td class="py-3 text-right whitespace-nowrap tabular-nums">{{ $mov->valor_unitario !== null ? $dinheiro($mov->valor_unitario) : '—' }}</td>
                                    <td @class(['py-3 text-right whitespace-nowrap tabular-nums', 'text-esgotado' => ($mov->lucro() ?? 0) < 0])>
                                        {{ $mov->lucro() !== null ? $dinheiro($mov->lucro()) : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-suave">Nenhuma movimentação ainda.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">{{ $extrato->links() }}</div>
            </section>
        </div>
@endsection

@push('scripts')
    <script>
        // Mostra só os campos do tipo escolhido. Os escondidos ficam desabilitados
        // para não irem no envio (os dois selects de motivo têm o mesmo name)
        const radiosTipo = document.querySelectorAll('input[name="tipo"]');
        const rotuloQuantidade = document.querySelector('label[for="quantidade"]');

        function mostrarCampos() {
            const tipo = document.querySelector('input[name="tipo"]:checked').value;

            document.querySelectorAll('[data-so]').forEach((bloco) => {
                const visivel = bloco.dataset.so === tipo;
                bloco.hidden = ! visivel;
                bloco.querySelectorAll('input, select').forEach((campo) => campo.disabled = ! visivel);
            });

            rotuloQuantidade.textContent = tipo === 'ajuste' ? rotuloQuantidade.dataset.textoAjuste : rotuloQuantidade.dataset.textoPadrao;
        }

        radiosTipo.forEach((radio) => radio.addEventListener('change', mostrarCampos));
        mostrarCampos();

        const mensagemSucesso = document.getElementById('mensagem-sucesso');

        if (mensagemSucesso) {
            setTimeout(() => {
                mensagemSucesso.classList.add('opacity-0');
                setTimeout(() => mensagemSucesso.remove(), 700);
            }, 5000);
        }
    </script>
@endpush
