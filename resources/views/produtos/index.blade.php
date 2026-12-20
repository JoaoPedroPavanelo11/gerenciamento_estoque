@extends('layouts.app')

@section('titulo', $ehDono ? 'Dashboard' : 'Estoque de ' . $dono->nome)

@section('sidebar')
        <!-- Outras empresas: quem tem a chave consegue ver o estoque de outro usuario -->
        <div class="mt-8 flex flex-col gap-3 border-t border-linha pt-5">
            <h2 class="cartao-titulo">Outras empresas</h2>

            @if ($empresasLiberadas->isNotEmpty())
                <ul class="flex flex-col gap-1">
                    @foreach ($empresasLiberadas as $empresa)
                        <li>
                            <a href="/empresas/{{ $empresa->id }}/produtos"
                                class="flex min-h-10 items-center truncate rounded-full px-4 text-sm transition hover:bg-fundo @if ($empresa->id === $dono->id) bg-marca/10 font-medium text-marca @endif">
                                {{ $empresa->nome }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="/empresas/acessar" class="flex flex-col gap-1.5">
                @csrf
                <label for="chave" class="rotulo">Chave de acesso</label>
                <div class="flex gap-2">
                    <input type="text" id="chave" name="chave" placeholder="XXXXX-XXXXX" autocomplete="off" maxlength="11"
                        class="campo min-w-0 font-mono text-sm uppercase">
                    <button type="submit" class="botao botao-p">Abrir</button>
                </div>
                @error('chave')
                    <p class="texto-erro">{{ $message }}</p>
                @enderror
            </form>
        </div>

        <!-- Filtros -->
        <form method="GET" action="{{ url()->current() }}" class="mt-8 flex flex-col gap-5 border-t border-linha pt-5">

            <div class="flex items-center justify-between">
                <h2 class="cartao-titulo">Filtros</h2>
                <a href="{{ url()->current() }}" class="link text-sm">Limpar</a>
            </div>

            <!-- Buscar por nome -->
            <div class="flex flex-col gap-1.5">
                <label for="busca" class="rotulo">Buscar</label>
                <input type="search" id="busca" name="busca" value="{{ $busca }}" placeholder="Ex: Teclado" class="campo text-sm">
            </div>

            <!-- Situação do estoque -->
            <div class="flex flex-col gap-2">
                <p class="rotulo">Situação do estoque</p>

                @foreach ([
                    ['em_estoque', 'Em estoque', 'var(--c-ok)'],
                    ['baixo', 'Estoque baixo', 'var(--c-baixo)'],
                    ['esgotado', 'Esgotado', 'var(--c-esgotado)'],
                ] as [$valor, $texto, $cor])
                    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-linha px-3 text-sm transition hover:border-marca has-[:checked]:border-marca has-[:checked]:bg-marca/5">
                        <input type="checkbox" name="situacao[]" value="{{ $valor }}" class="size-4" style="accent-color: {{ $cor }}"
                            @checked(in_array($valor, $situacao))>
                        <span class="size-2 rounded-full" style="background-color: {{ $cor }}" aria-hidden="true"></span>
                        {{ $texto }}
                    </label>
                @endforeach
            </div>

            <div class="flex flex-col gap-2">
                <p class="rotulo">Categoria</p>

                <div class="flex max-h-56 flex-col gap-0.5 overflow-y-auto rounded-xl border border-linha p-2">
                    @foreach ($categorias as $item)
                        <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm hover:bg-fundo">
                            <input type="checkbox" name="categoria[]" value="{{ $item->slug }}" class="size-4 accent-[var(--c-marca)]"
                                @checked(in_array($item->slug, $categoria))>
                            {{ $item->nome }}
                        </label>
                    @endforeach
                    <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-lg px-2 text-sm text-suave hover:bg-fundo">
                        <input type="checkbox" name="categoria[]" value="{{ \App\Models\Categoria::SEM_CATEGORIA }}" class="size-4 accent-[var(--c-marca)]"
                            @checked(in_array(\App\Models\Categoria::SEM_CATEGORIA, $categoria))>
                        Sem categoria
                    </label>
                </div>
            </div>

            <!-- Preço máximo -->
            <div class="flex flex-col gap-1.5">
                <div class="flex justify-between">
                    <label for="preco_max" class="rotulo">Preço máximo</label>
                    <!-- Slider no final = sem limite de preço (mostra todos os produtos) -->
                    <span id="valor_preco" class="text-sm font-medium">
                        @if ($precoSlider < $precoTeto)
                            R$ {{ number_format($precoSlider, 0, ',', '.') }}
                        @else
                            Sem limite
                        @endif
                    </span>
                </div>
                <input type="range" id="preco_max" name="preco_max" min="0" max="{{ $precoTeto }}" step="50"
                    value="{{ $precoSlider }}" class="accent-[var(--c-marca)]">
            </div>

            <!-- Ordenar -->
            <div class="flex flex-col gap-1.5">
                <label for="ordem" class="rotulo">Ordenar por</label>
                <select id="ordem" name="ordem" class="campo text-sm">
                    <option value="recentes" @selected($ordem === 'recentes')>Mais recentes</option>
                    <option value="menor_preco" @selected($ordem === 'menor_preco')>Menor preço</option>
                    <option value="nome" @selected($ordem === 'nome')>Nome A–Z</option>
                </select>
            </div>

            <button type="submit" class="botao w-full">Filtrar</button>
        </form>
@endsection

@section('conteudo')

        <!-- Cabeçalho -->
        <div class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                @if ($ehDono)
                    <h2 class="titulo-pagina">Dashboard</h2>
                @else
                    <h2 class="titulo-pagina flex flex-wrap items-center gap-3">
                        Estoque de {{ $dono->nome }}
                        <span class="etiqueta font-sans">somente leitura</span>
                    </h2>
                @endif
                <p class="mt-2 text-suave">Resumo e produtos do estoque</p>
            </div>

            @if ($ehDono)
                <div class="flex flex-wrap gap-2">
                    <a href="/produtos/relatorio" class="botao-contorno botao-p">Gerar relatório</a>
                    <a href="/produtos/create" class="botao botao-p">+ Novo produto</a>
                </div>
            @else
                <a href="/produtos" class="botao-contorno botao-p">Voltar para o meu estoque</a>
            @endif
        </div>

        <!-- Chave de acesso do dono: ele passa essa chave para quem pode ver o estoque -->
        @if ($ehDono)
            <div class="cartao mb-6 flex flex-wrap items-center gap-x-4 gap-y-2 !py-4">
                <p class="text-sm text-suave">Sua chave de acesso</p>
                <code id="minha-chave" class="rounded-lg bg-fundo px-3 py-1 font-mono text-sm font-medium tracking-wider">{{ auth()->user()->chave_acesso }}</code>
                <button type="button" id="copiar-chave" class="link min-h-8 text-sm">Copiar</button>

                <form action="/chave-acesso/trocar" method="POST" class="ml-auto"
                    onsubmit="return confirm('Quem usa a chave atual vai perder o acesso. Trocar mesmo assim?')">
                    @csrf
                    <button type="submit" class="min-h-8 text-sm text-suave underline-offset-4 transition hover:text-esgotado hover:underline">Gerar chave nova</button>
                </form>

                <p class="basis-full text-xs text-suave">Só quem tiver essa chave consegue ver os seus produtos. Ninguém consegue editar.</p>
            </div>
        @endif

        @if ($produtosSemCusto > 0)
            <div class="aviso mb-6">
                <p class="font-medium">
                    {{ $produtosSemCusto === 1 ? '1 produto está' : "{$produtosSemCusto} produtos estão" }} sem custo informado
                </p>
                <p class="mt-1 text-suave">
                    Eles foram cadastrados antes do custo ser obrigatório, por isso o lucro das vendas deles aparece errado.
                    Clique em <strong class="text-tinta">Informar custo</strong> nos produtos marcados abaixo.
                </p>
            </div>
        @endif

        @if ($produtosSemCategoria > 0)
            <div class="aviso mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-medium">
                        {{ $produtosSemCategoria === 1 ? '1 produto em estoque está' : "{$produtosSemCategoria} produtos em estoque estão" }} sem categoria
                    </p>
                    <p class="mt-1 text-suave">Eles foram cadastrados antes da categoria ser obrigatória.</p>
                </div>
                <a href="/produtos/categorias" class="botao botao-p">Organizar agora</a>
            </div>
        @endif

        <!-- Mensagem de sucesso -->
        @if (session('msg'))
            <p id="mensagem-sucesso" class="sucesso mb-6 transition-opacity duration-700">
                {{ session('msg') }}
            </p>
        @endif

        @include('produtos.partials.dashboard')

        <!-- Produtos -->
        <div id="produtos" class="mb-5 flex scroll-mt-6 items-baseline justify-between gap-4">
            <h3 class="titulo text-[2rem]">Produtos</h3>
            <div class="flex items-center gap-4">
                <p class="text-sm text-suave">{{ $produtos->count() }} produtos cadastrados</p>
                @if ($ehDono && $produtos->isNotEmpty())
                    <a href="/produtos/exportar?{{ http_build_query(request()->query()) }}" class="link text-sm">Exportar CSV</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($produtos as $produto)
                <article class="cartao card-sobe flex flex-col gap-2">
                    @if ($produto->foto)
                        <img src="{{ Storage::url($produto->foto) }}" alt="{{ $produto->nome }}" loading="lazy"
                            class="-mx-1 mb-1 aspect-[4/3] w-[calc(100%+0.5rem)] rounded-2xl object-cover">
                    @endif

                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-lg font-medium leading-snug">{{ $produto->nome }}</h3>

                        {{-- Tag de situação do estoque --}}
                        @switch($produto->situacao())
                            @case('esgotado')
                                <span class="etiqueta etiqueta-esgotado">Esgotado</span>
                                @break
                            @case('baixo')
                                <span class="etiqueta etiqueta-baixo">Estoque baixo</span>
                                @break
                            @default
                                <span class="etiqueta etiqueta-ok">Em estoque</span>
                        @endswitch
                    </div>

                    <p class="text-xs text-suave" data-categoria-card>{{ $produto->categoria?->nome ?? 'Sem categoria' }}</p>

                    @if ($produto->fornecedor)
                        <p class="text-xs text-suave">Fornecedor: {{ $produto->fornecedor->nome }}</p>
                    @endif

                    <p class="text-sm text-suave">{{ $produto->descricao }}</p>

                    @if ($ehDono && $produto->custo_pendente)
                        <a href="/produtos/{{ $produto->id }}/movimentacoes" class="etiqueta etiqueta-baixo w-fit transition hover:brightness-95">
                            ⚠ Informar custo
                        </a>
                    @endif

                    @if ($ehDono && ! $produto->categoria_id && $produto->quantidade > 0)
                        <a href="/produtos/categorias" class="etiqueta etiqueta-baixo w-fit transition hover:brightness-95">
                            ⚠ Escolher categoria
                        </a>
                    @endif

                    <div class="mt-auto flex items-baseline justify-between border-t border-linha pt-3">
                        <span class="titulo text-[1.7rem]">
                            R$ {{ number_format($produto->preco, 2, ',', '.') }}
                        </span>
                        <span class="text-sm text-suave" title="Estoque mínimo: {{ $produto->estoque_minimo }}">{{ $produto->quantidade }} un.</span>
                    </div>

                    {{-- So o dono do estoque pode editar e excluir. Quem entrou com a chave de acesso nao ve os botões --}}
                    @if ($ehDono)
                        <div class="mt-1 flex gap-2">
                            <a href="/produtos/{{ $produto->id }}/movimentacoes" class="botao botao-p flex-1">Movimentar</a>
                            <a href="/produtos/{{ $produto->id }}/edit" class="botao-contorno botao-p flex-1">Editar</a>

                            {{-- Lixeira: fica vermelha com o mouse em cima. O clique so abre o aviso de confirmação --}}
                            <button type="button" title="Excluir produto" aria-label="Excluir {{ $produto->nome }}"
                                data-excluir-url="/produtos/{{ $produto->id }}" data-excluir-nome="{{ $produto->nome }}"
                                class="botao-excluir grid size-10 shrink-0 place-items-center rounded-full border border-linha text-suave transition hover:-translate-y-px hover:border-esgotado hover:bg-esgotado/10 hover:text-esgotado active:scale-95">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true">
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
                <p class="cartao col-span-full text-center text-suave">Nenhum produto cadastrado.</p>
            @endforelse
        </div>

        {{-- Aviso de confirmação da exclusão. Fica escondido e so abre quando clica numa lixeira.
             Um aviso so serve para todos os cards: o JS troca o nome e o endereço do produto clicado --}}
        @if ($ehDono)
            <dialog id="modal-excluir"
                class="m-auto w-full max-w-md rounded-[24px] border border-linha bg-superficie text-tinta backdrop:bg-black/60 backdrop:backdrop-blur-sm">
                {{-- O espaçamento fica nessa div (e nao no dialog) para o clique "fora da caixa" funcionar certinho --}}
                <div class="p-7">
                    <h3 class="titulo text-[2rem]">Excluir produto?</h3>
                    <p class="mt-3 text-sm leading-relaxed text-suave">
                        <strong id="modal-excluir-nome" class="text-tinta"></strong> vai para a lixeira.
                        Você pode restaurar em até {{ \App\Models\Produto::DIAS_NA_LIXEIRA }} dias; depois disso ele é apagado de vez.
                    </p>

                    <form id="form-excluir" method="POST" class="mt-7 flex justify-end gap-2">
                        @csrf
                        @method('DELETE')
                        <button type="button" id="cancelar-excluir" class="botao-contorno botao-p">Cancelar</button>
                        <button type="submit" class="botao botao-perigo botao-p">Sim, excluir</button>
                    </form>
                </div>
            </dialog>
        @endif

        @if ($ehDono)
            @include('produtos.partials.assistente')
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
