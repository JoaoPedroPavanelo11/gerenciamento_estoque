@extends('layouts.app')

@section('titulo', $ehDono ? 'Dashboard' : 'Estoque de ' . $dono->nome)

@section('sidebar')
        <!-- Outras empresas: quem tem a chave consegue ver o estoque de outro usuario -->
        <div class="mt-6 flex flex-col gap-3 border-t border-gray-200 pt-5 dark:border-gray-800">
            <h2 class="text-sm font-medium">Outras empresas</h2>

            @if ($empresasLiberadas->isNotEmpty())
                <ul class="flex flex-col gap-1">
                    @foreach ($empresasLiberadas as $empresa)
                        <li>
                            <a href="/empresas/{{ $empresa->id }}/produtos"
                                class="block truncate rounded-md px-3 py-2 text-sm hover:bg-gray-100 dark:hover:bg-gray-800 @if ($empresa->id === $dono->id) bg-gray-100 dark:bg-gray-800 @endif">
                                {{ $empresa->nome }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="/empresas/acessar" class="flex flex-col gap-1">
                @csrf
                <label for="chave" class="text-xs text-gray-500 dark:text-gray-400">Chave de acesso</label>
                <div class="flex gap-2">
                    <input type="text" id="chave" name="chave" placeholder="XXXXX-XXXXX" autocomplete="off" maxlength="11"
                        class="w-full min-w-0 rounded-md border border-gray-300 bg-white px-3 py-2 font-mono text-sm uppercase focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900">
                    <button type="submit"
                        class="rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">Abrir</button>
                </div>
                @error('chave')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </form>
        </div>

        <!-- Filtros -->
        <form method="GET" action="{{ url()->current() }}" class="mt-6 flex flex-col gap-5 border-t border-gray-200 pt-5 dark:border-gray-800">

            <div class="flex items-center justify-between">
                <h2 class="text-sm font-medium">Filtros</h2>
                <a href="{{ url()->current() }}" class="text-xs text-blue-600 hover:underline dark:text-blue-400">Limpar</a>
            </div>

            <!-- Buscar por nome -->
            <div class="flex flex-col gap-1">
                <label for="busca" class="text-xs text-gray-500 dark:text-gray-400">Buscar</label>
                <input type="search" id="busca" name="busca" value="{{ $busca }}" placeholder="Ex: Teclado"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900">
            </div>

            <!-- Situação do estoque -->
            <div class="flex flex-col gap-2">
                <p class="text-xs text-gray-500 dark:text-gray-400">Situação do estoque</p>

                <label class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                    <input type="checkbox" name="situacao[]" value="em_estoque" class="accent-green-600"
                        @checked(in_array('em_estoque', $situacao))>
                    Em estoque
                </label>

                <label class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                    <input type="checkbox" name="situacao[]" value="baixo" class="accent-yellow-500"
                        @checked(in_array('baixo', $situacao))>
                    Estoque baixo
                </label>

                <label class="flex items-center gap-2 rounded-md border border-gray-200 px-3 py-2 text-sm dark:border-gray-800">
                    <input type="checkbox" name="situacao[]" value="esgotado" class="accent-red-600"
                        @checked(in_array('esgotado', $situacao))>
                    Esgotado
                </label>
            </div>

            <div class="flex flex-col gap-2">
                <p class="text-xs text-gray-500 dark:text-gray-400">Categoria</p>

                <div class="flex max-h-56 flex-col gap-1 overflow-y-auto rounded-md border border-gray-200 p-2 dark:border-gray-800">
                    @foreach ($categorias as $item)
                        <label class="flex items-center gap-2 rounded px-1 py-1 text-sm hover:bg-gray-50 dark:hover:bg-gray-800">
                            <input type="checkbox" name="categoria[]" value="{{ $item->slug }}" class="accent-blue-600"
                                @checked(in_array($item->slug, $categoria))>
                            {{ $item->nome }}
                        </label>
                    @endforeach
                    <label class="flex items-center gap-2 rounded px-1 py-1 text-sm text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-800">
                        <input type="checkbox" name="categoria[]" value="{{ \App\Models\Categoria::SEM_CATEGORIA }}" class="accent-blue-600"
                            @checked(in_array(\App\Models\Categoria::SEM_CATEGORIA, $categoria))>
                        Sem categoria
                    </label>
                </div>
            </div>

            <!-- Preço máximo -->
            <div class="flex flex-col gap-1">
                <div class="flex justify-between">
                    <label for="preco_max" class="text-xs text-gray-500 dark:text-gray-400">Preço máximo</label>
                    <!-- Slider no final = sem limite de preço (mostra todos os produtos) -->
                    <span id="valor_preco" class="text-sm">
                        @if ($precoSlider < $precoTeto)
                            R$ {{ number_format($precoSlider, 0, ',', '.') }}
                        @else
                            Sem limite
                        @endif
                    </span>
                </div>
                <input type="range" id="preco_max" name="preco_max" min="0" max="{{ $precoTeto }}" step="50"
                    value="{{ $precoSlider }}" class="accent-blue-600">
            </div>

            <!-- Ordenar -->
            <div class="flex flex-col gap-1">
                <label for="ordem" class="text-xs text-gray-500 dark:text-gray-400">Ordenar por</label>
                <select id="ordem" name="ordem"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900">
                    <option value="recentes" @selected($ordem === 'recentes')>Mais recentes</option>
                    <option value="menor_preco" @selected($ordem === 'menor_preco')>Menor preço</option>
                    <option value="nome" @selected($ordem === 'nome')>Nome A–Z</option>
                </select>
            </div>

            <button type="submit"
                class="rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                Filtrar
            </button>
        </form>
@endsection

@section('conteudo')

        <!-- Cabeçalho -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                @if ($ehDono)
                    <h2 class="text-xl font-medium">Dashboard</h2>
                @else
                    <h2 class="flex items-center gap-2 text-xl font-medium">
                        Estoque de {{ $dono->nome }}
                        <span class="rounded-full border border-gray-300 px-2 py-0.5 text-xs font-normal text-gray-500 dark:border-gray-700 dark:text-gray-400">somente leitura</span>
                    </h2>
                @endif
                <p class="text-sm text-gray-500 dark:text-gray-400">Resumo e produtos do estoque</p>
            </div>

            @if ($ehDono)
                <div class="flex gap-2">
                    <a href="/produtos/relatorio"
                        class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                        Gerar relatório
                    </a>
                    <a href="/produtos/create"
                        class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">
                        + Novo produto
                    </a>
                </div>
            @else
                <a href="/produtos"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                    Voltar para o meu estoque
                </a>
            @endif
        </div>

        <!-- Chave de acesso do dono: ele passa essa chave para quem pode ver o estoque -->
        @if ($ehDono)
            <div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-gray-800 dark:bg-gray-900">
                <p class="text-sm text-gray-500 dark:text-gray-400">Sua chave de acesso</p>
                <code id="minha-chave" class="font-mono text-sm font-medium tracking-wider">{{ auth()->user()->chave_acesso }}</code>
                <button type="button" id="copiar-chave" class="text-xs text-blue-600 hover:underline dark:text-blue-400">Copiar</button>

                <form action="/chave-acesso/trocar" method="POST" class="ml-auto"
                    onsubmit="return confirm('Quem usa a chave atual vai perder o acesso. Trocar mesmo assim?')">
                    @csrf
                    <button type="submit" class="text-xs text-gray-500 hover:text-red-600 hover:underline dark:text-gray-400">Gerar chave nova</button>
                </form>

                <p class="basis-full text-xs text-gray-500 dark:text-gray-400">Só quem tiver essa chave consegue ver os seus produtos. Ninguém consegue editar.</p>
            </div>
        @endif

        @if ($produtosSemCusto > 0)
            <div class="mb-6 rounded-xl border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900 dark:border-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-200">
                <p class="font-medium">
                    {{ $produtosSemCusto === 1 ? '1 produto está' : "{$produtosSemCusto} produtos estão" }} sem custo informado
                </p>
                <p class="mt-1 text-yellow-800 dark:text-yellow-300">
                    Eles foram cadastrados antes do custo ser obrigatório, por isso o lucro das vendas deles aparece errado.
                    Clique em <strong>Informar custo</strong> nos produtos marcados abaixo.
                </p>
            </div>
        @endif

        @if ($produtosSemCategoria > 0)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-yellow-900 dark:border-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-200">
                <div>
                    <p class="font-medium">
                        {{ $produtosSemCategoria === 1 ? '1 produto em estoque está' : "{$produtosSemCategoria} produtos em estoque estão" }} sem categoria
                    </p>
                    <p class="mt-1 text-yellow-800 dark:text-yellow-300">Eles foram cadastrados antes da categoria ser obrigatória.</p>
                </div>
                <a href="/produtos/categorias"
                    class="rounded-md bg-yellow-500 px-3 py-1.5 text-sm font-medium text-yellow-950 hover:bg-yellow-400">
                    Organizar agora
                </a>
            </div>
        @endif

        <!-- Mensagem de sucesso -->
        @if (session('msg'))
            <p id="mensagem-sucesso" class="mb-6 rounded-md bg-green-50 p-3 text-sm text-green-800 transition-opacity duration-700 dark:bg-green-950 dark:text-green-300">
                {{ session('msg') }}
            </p>
        @endif

        @include('produtos.partials.dashboard')

        <!-- Produtos -->
        <div id="produtos" class="mb-4 flex scroll-mt-6 items-baseline justify-between">
            <h3 class="text-lg font-medium">Produtos</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $produtos->count() }} produtos cadastrados</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($produtos as $produto)
                <article class="flex flex-col gap-2 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-medium">{{ $produto->nome }}</h3>

                        {{-- Tag de situação do estoque --}}
                        @switch($produto->situacao())
                            @case('esgotado')
                                <span class="shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-700 dark:bg-red-900/40 dark:text-red-300">Esgotado</span>
                                @break
                            @case('baixo')
                                <span class="shrink-0 rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300">Estoque baixo</span>
                                @break
                            @default
                                <span class="shrink-0 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700 dark:bg-green-900/40 dark:text-green-300">Em estoque</span>
                        @endswitch
                    </div>

                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $produto->categoria?->nome ?? 'Sem categoria' }}</p>

                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $produto->descricao }}</p>

                    @if ($ehDono && $produto->custo_pendente)
                        <a href="/produtos/{{ $produto->id }}/movimentacoes"
                            class="w-fit rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium text-yellow-800 hover:bg-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300">
                            ⚠ Informar custo
                        </a>
                    @endif

                    @if ($ehDono && ! $produto->categoria_id && $produto->quantidade > 0)
                        <a href="/produtos/categorias"
                            class="w-fit rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-medium text-yellow-800 hover:bg-yellow-200 dark:bg-yellow-900/40 dark:text-yellow-300">
                            ⚠ Escolher categoria
                        </a>
                    @endif

                    <div class="mt-auto flex items-baseline justify-between pt-2">
                        <span class="font-medium">
                            R$ {{ number_format($produto->preco, 2, ',', '.') }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $produto->quantidade }} un.</span>
                    </div>

                    {{-- So o dono do estoque pode editar e excluir. Quem entrou com a chave de acesso nao ve os botões --}}
                    @if ($ehDono)
                        <div class="mt-2 flex gap-2">
                            <a href="/produtos/{{ $produto->id }}/movimentacoes"
                                class="flex-1 rounded-md bg-blue-600 px-3 py-1.5 text-center text-xs font-medium uppercase tracking-wide text-white hover:bg-blue-700">
                                Movimentar
                            </a>
                            <a href="/produtos/{{ $produto->id }}/edit"
                                class="flex-1 rounded-md border border-gray-300 px-3 py-1.5 text-center text-xs font-medium uppercase tracking-wide hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                                Editar
                            </a>

                            {{-- Lixeira: fica vermelha com o mouse em cima. O clique so abre o aviso de confirmação --}}
                            <button type="button" title="Excluir produto" aria-label="Excluir {{ $produto->nome }}"
                                data-excluir-url="/produtos/{{ $produto->id }}" data-excluir-nome="{{ $produto->nome }}"
                                class="botao-excluir rounded-md border border-gray-300 px-2 text-gray-500 transition-colors hover:border-red-600 hover:bg-red-50 hover:text-red-600 dark:border-gray-700 dark:text-gray-400 dark:hover:border-red-500 dark:hover:bg-red-950 dark:hover:text-red-400">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4">
                                    <path d="M3 6h18" />
                                    <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6" />
                                    <path d="M10 11v6" />
                                    <path d="M14 11v6" />
                                </svg>
                            </button>
                        </div>
                    @endif
                </article>
            @empty
                <p class="col-span-full text-sm text-gray-500 dark:text-gray-400">Nenhum produto cadastrado.</p>
            @endforelse
        </div>

        {{-- Aviso de confirmação da exclusão. Fica escondido e so abre quando clica numa lixeira.
             Um aviso so serve para todos os cards: o JS troca o nome e o endereço do produto clicado --}}
        @if ($ehDono)
            <dialog id="modal-excluir"
                class="m-auto w-full max-w-sm rounded-xl border border-gray-200 bg-white text-gray-900 backdrop:bg-black/60 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-100">
                {{-- O espaçamento fica nessa div (e nao no dialog) para o clique "fora da caixa" funcionar certinho --}}
                <div class="p-6">
                    <h3 class="text-lg font-medium">Excluir produto?</h3>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Você está prestes a excluir <strong id="modal-excluir-nome" class="text-gray-900 dark:text-gray-100"></strong>
                        permanentemente. Essa ação não pode ser desfeita. Deseja continuar?
                    </p>

                    <form id="form-excluir" method="POST" class="mt-6 flex justify-end gap-2">
                        @csrf
                        @method('DELETE')
                        <button type="button" id="cancelar-excluir"
                            class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                            Sim, excluir
                        </button>
                    </form>
                </div>
            </dialog>
        @endif

@endsection

@push('scripts')
    <script>
        // Mostra o preço enquanto arrasta a barra
        const precoMax = document.getElementById('preco_max');
        const valorPreco = document.getElementById('valor_preco');

        // No final da barra nao tem limite: aparecem todos os produtos
        precoMax.addEventListener('input', () => {
            valorPreco.textContent = Number(precoMax.value) >= Number(precoMax.max)
                ? 'Sem limite'
                : 'R$ ' + Number(precoMax.value).toLocaleString('pt-BR');
        });

        // Mensagem de sucesso some sozinha depois de 10 segundos
        const mensagemSucesso = document.getElementById('mensagem-sucesso');

        if (mensagemSucesso) {
            setTimeout(() => {
                mensagemSucesso.classList.add('opacity-0'); // começa a sumir (efeito de fade)
                setTimeout(() => mensagemSucesso.remove(), 700); // tira da tela quando o fade termina
            }, 10000);
        }

        // Copia a chave de acesso (o botao so existe na tela do proprio usuario)
        const copiarChave = document.getElementById('copiar-chave');

        if (copiarChave) {
            copiarChave.addEventListener('click', async () => {
                await navigator.clipboard.writeText(document.getElementById('minha-chave').textContent.trim());
                copiarChave.textContent = 'Copiado';
                setTimeout(() => copiarChave.textContent = 'Copiar', 1500);
            });
        }

        // Exclusão: a lixeira so abre o aviso. O produto so é apagado se clicar em "Sim, excluir"
        const modalExcluir = document.getElementById('modal-excluir');

        if (modalExcluir) {
            const formExcluir = document.getElementById('form-excluir');
            const nomeExcluir = document.getElementById('modal-excluir-nome');

            document.querySelectorAll('.botao-excluir').forEach((botao) => {
                botao.addEventListener('click', () => {
                    formExcluir.action = botao.dataset.excluirUrl;     // ex: /produtos/7
                    nomeExcluir.textContent = botao.dataset.excluirNome; // textContent: nome entra como texto, nunca como HTML
                    modalExcluir.showModal();
                });
            });

            // "Cancelar" fecha sem apagar nada (a tecla Esc também fecha, isso o <dialog> ja faz sozinho)
            document.getElementById('cancelar-excluir').addEventListener('click', () => modalExcluir.close());

            // Clicar no fundo escuro, fora da caixa, também cancela
            modalExcluir.addEventListener('click', (evento) => {
                if (evento.target === modalExcluir) {
                    modalExcluir.close();
                }
            });
        }
    </script>
@endpush
