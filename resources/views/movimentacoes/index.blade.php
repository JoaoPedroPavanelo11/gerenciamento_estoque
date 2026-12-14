@extends('layouts.app')

@section('titulo', 'Movimentar ' . $produto->nome)

@use('App\Models\HistoricoProduto')

@php
    $dinheiro = fn ($valor) => 'R$ ' . number_format((float) $valor, 2, ',', '.');
    $campo = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-950';
    $rotulo = 'text-xs text-gray-500 dark:text-gray-400';
    $tipoAtual = old('tipo', 'entrada');
@endphp

@section('conteudo')

        <div class="mb-6">
            <a href="/produtos" class="text-sm text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">&larr; Voltar para produtos</a>
            <h2 class="mt-2 text-xl font-medium">{{ $produto->nome }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Entradas, saídas e ajustes do estoque desse produto.</p>
        </div>

        @if (session('msg'))
            <p id="mensagem-sucesso" class="mb-6 rounded-md bg-green-50 p-3 text-sm text-green-800 transition-opacity duration-700 dark:bg-green-950 dark:text-green-300">
                {{ session('msg') }}
            </p>
        @endif

        @if ($produto->custo_pendente)
            <div class="mb-6 rounded-xl border border-yellow-300 bg-yellow-50 p-4 dark:border-yellow-800 dark:bg-yellow-950/40">
                <h3 class="font-medium text-yellow-900 dark:text-yellow-200">Informe o custo deste produto</h3>
                <p class="mt-1 text-sm text-yellow-800 dark:text-yellow-300">
                    As {{ $produto->quantidade }} un. em estoque entraram antes do custo ser obrigatório e estão com custo R$ 0,00.
                    Enquanto isso não for corrigido, o lucro das vendas aparece maior do que é.
                </p>

                <form action="/produtos/{{ $produto->id }}/custo" method="POST" class="mt-3 flex flex-wrap items-start gap-2">
                    @csrf
                    @method('PUT')
                    <div class="flex flex-col gap-1">
                        <label for="custo" class="sr-only">Custo por unidade</label>
                        <input type="text" id="custo" name="custo" value="{{ old('custo') }}" inputmode="decimal" autocomplete="off"
                            placeholder="Custo por unidade (ex: 10,50)" required class="{{ $campo }} sm:w-64">
                        @error('custo', 'custo')
                            <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="rounded-md bg-yellow-600 px-4 py-2 text-sm font-medium text-white hover:bg-yellow-700">
                        Salvar custo
                    </button>
                </form>
            </div>
        @endif

        <!-- Resumo -->
        <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="{{ $rotulo }}">Em estoque</p>
                <p class="text-2xl font-medium">{{ $produto->quantidade }} <span class="text-sm font-normal text-gray-500">un.</span></p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="{{ $rotulo }}">Custo médio</p>
                <p class="text-2xl font-medium">{{ $dinheiro($produto->custo_medio) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <p class="{{ $rotulo }}">Lucro com vendas</p>
                <p @class(['text-2xl font-medium', 'text-red-600 dark:text-red-400' => $lucroTotal < 0])>{{ $dinheiro($lucroTotal) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[360px_1fr]">

            <!-- Nova movimentação -->
            <form action="/produtos/{{ $produto->id }}/movimentacoes" method="POST"
                class="flex h-fit flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                @csrf

                <h3 class="font-medium">Nova movimentação</h3>

                <!-- Tipo: os campos abaixo mudam conforme a escolha -->
                <div class="grid grid-cols-3 gap-1 rounded-lg bg-gray-100 p-1 text-sm dark:bg-gray-800">
                    @foreach (['entrada' => 'Entrada', 'saida' => 'Saída', 'ajuste' => 'Ajuste'] as $valor => $texto)
                        <label class="cursor-pointer">
                            <input type="radio" name="tipo" value="{{ $valor }}" class="peer sr-only" @checked($tipoAtual === $valor)>
                            <span class="block rounded-md py-1.5 text-center text-gray-500 peer-checked:bg-white peer-checked:font-medium peer-checked:text-gray-900 peer-checked:shadow-sm dark:text-gray-400 dark:peer-checked:bg-gray-950 dark:peer-checked:text-gray-100">{{ $texto }}</span>
                        </label>
                    @endforeach
                </div>

                @if ($errors->any())
                    <div class="rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950 dark:text-red-300">
                        @foreach ($errors->all() as $erro)
                            <p>{{ $erro }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-col gap-1">
                    <label for="quantidade" class="{{ $rotulo }}" data-texto-ajuste="Quantidade contada na prateleira" data-texto-padrao="Quantidade">Quantidade</label>
                    <input type="number" id="quantidade" name="quantidade" min="0" step="1" required value="{{ old('quantidade') }}" class="{{ $campo }}">
                    <p data-so="ajuste" class="text-xs text-gray-500 dark:text-gray-400">
                        Digite o total que você contou. O sistema calcula a diferença para os {{ $produto->quantidade }} un. atuais.
                    </p>
                </div>

                <div data-so="entrada" class="flex flex-col gap-1">
                    <label for="motivo_entrada" class="{{ $rotulo }}">Motivo</label>
                    <select id="motivo_entrada" name="motivo" class="{{ $campo }}">
                        @foreach ($motivosEntrada as $chave => $nome)
                            <option value="{{ $chave }}" @selected(old('motivo') === $chave)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div data-so="saida" class="flex flex-col gap-1">
                    <label for="motivo_saida" class="{{ $rotulo }}">Motivo</label>
                    <select id="motivo_saida" name="motivo" class="{{ $campo }}">
                        @foreach ($motivosSaida as $chave => $nome)
                            <option value="{{ $chave }}" @selected(old('motivo') === $chave)>{{ $nome }}</option>
                        @endforeach
                    </select>
                </div>

                <div data-so="entrada" class="flex flex-col gap-1">
                    <label for="custo_unitario" class="{{ $rotulo }}">Custo por unidade (opcional)</label>
                    <input type="text" id="custo_unitario" name="custo_unitario" inputmode="decimal" placeholder="0,00" value="{{ old('custo_unitario') }}" class="{{ $campo }}">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Quanto você pagou. Entra no cálculo do custo médio.</p>
                </div>

                <div data-so="saida" class="flex flex-col gap-1">
                    <label for="valor_unitario" class="{{ $rotulo }}">Valor de venda por unidade (opcional)</label>
                    <input type="text" id="valor_unitario" name="valor_unitario" inputmode="decimal" placeholder="{{ number_format($produto->preco, 2, ',', '.') }}" value="{{ old('valor_unitario') }}" class="{{ $campo }}">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Preenchendo, o sistema calcula o lucro da venda.</p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="observacao" class="{{ $rotulo }}">Observação (opcional)</label>
                    <input type="text" id="observacao" name="observacao" maxlength="255" value="{{ old('observacao') }}" class="{{ $campo }}">
                </div>

                <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Registrar
                </button>
            </form>

            <!-- Extrato -->
            <section class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                <h3 class="mb-3 font-medium">Extrato</h3>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-left text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">
                                <th class="pb-2 font-normal">Data</th>
                                <th class="pb-2 font-normal">Movimento</th>
                                <th class="pb-2 text-right font-normal">Qtd.</th>
                                <th class="pb-2 text-right font-normal">Saldo</th>
                                <th class="pb-2 text-right font-normal">Custo un.</th>
                                <th class="pb-2 text-right font-normal">Venda un.</th>
                                <th class="pb-2 text-right font-normal">Lucro</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($extrato as $mov)
                                <tr class="border-b border-gray-100 align-top dark:border-gray-800">
                                    <td class="py-2 pr-3 whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $mov->created_at->timezone(HistoricoProduto::FUSO)->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-2 pr-3">
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs font-medium',
                                            'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300' => $mov->ehEntrada(),
                                            'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' => ! $mov->ehEntrada(),
                                        ])>{{ $mov->nomeDoMotivo() }}</span>
                                        @if ($mov->observacao)
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $mov->observacao }}</p>
                                        @endif
                                    </td>
                                    <td @class([
                                        'py-2 text-right font-medium whitespace-nowrap',
                                        'text-green-700 dark:text-green-400' => $mov->ehEntrada(),
                                        'text-red-700 dark:text-red-400' => ! $mov->ehEntrada(),
                                    ])>{{ $mov->ehEntrada() ? '+' : '−' }}{{ $mov->quantidade }}</td>
                                    <td class="py-2 text-right whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $mov->saldo_anterior }} &rarr; <span class="text-gray-900 dark:text-gray-100">{{ $mov->saldo_posterior }}</span>
                                    </td>
                                    <td class="py-2 text-right whitespace-nowrap">{{ $dinheiro($mov->custo_unitario) }}</td>
                                    <td class="py-2 text-right whitespace-nowrap">{{ $mov->valor_unitario !== null ? $dinheiro($mov->valor_unitario) : '—' }}</td>
                                    <td @class(['py-2 text-right whitespace-nowrap', 'text-red-600 dark:text-red-400' => ($mov->lucro() ?? 0) < 0])>
                                        {{ $mov->lucro() !== null ? $dinheiro($mov->lucro()) : '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-gray-500 dark:text-gray-400">Nenhuma movimentação ainda.</td>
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
