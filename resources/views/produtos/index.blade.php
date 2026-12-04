<!DOCTYPE html>
<html lang="pt-BR" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Aplica o tema salvo , e faz o modo escuro/claro -->
    <script>
        if (localStorage.getItem('tema') === 'claro') {
            document.documentElement.classList.remove('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>Produtos</title>
</head>

<body class="min-h-screen grid grid-cols-[240px_1fr] bg-gray-100 text-gray-900 dark:bg-black dark:text-gray-100">
    <aside class="border-r border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-950">
        <div class="mb-4 flex items-center justify-between">
            <h1 class="text-lg font-medium">Estoque</h1>

            <button type="button" id="botao-tema" aria-label="Alternar tema claro/escuro"
                class="rounded-md border border-gray-300 px-2 py-1 text-xs hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">
                <span class="dark:hidden">Escuro</span>
                <span class="hidden dark:inline">Claro</span>
            </button>
        </div>

        <nav>
            <ul class="flex flex-col gap-1">
                <li>
                    <a href="/produtos" class="block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800">Produtos</a>
                </li>

                <li>
                    <a href="/" class="block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800">Inicio</a>
                </li>

                <li>
                    <a href="/produtos/create" class="block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800">Criar Produtos</a>
                </li>
            </ul>
        </nav>

        <form method="GET" action="/produtos" class="mt-4 flex flex-col gap-4 border-t border-gray-200 pt-4 dark:border-gray-800">

            <div class="flex flex-col gap-1">
                <label for="busca" class="text-xs text-gray-500 dark:text-gray-400">Buscar</label>
                <input type="search" id="busca" name="busca" value="{{ request('busca') }}" placeholder="Teclado mecânico"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-900 dark:focus:ring-blue-900">
            </div>

            <fieldset class="flex flex-col gap-2">
                <legend class="mb-1 text-xs text-gray-500 dark:text-gray-400">Situação do estoque</legend>

                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="situacao[]" value="em_estoque" class="size-4 accent-blue-600"
                        @checked(in_array('em_estoque', request('situacao', [])))>
                    Em estoque
                </label>

                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="situacao[]" value="baixo" class="size-4 accent-blue-600"
                        @checked(in_array('baixo', request('situacao', [])))>
                    Estoque baixo
                </label>

                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="situacao[]" value="esgotado" class="size-4 accent-blue-600"
                        @checked(in_array('esgotado', request('situacao', [])))>
                    Esgotado
                </label>
            </fieldset>

            <div class="flex flex-col gap-1">
                <label for="preco_max" class="text-xs text-gray-500 dark:text-gray-400">Preço máximo</label>
                <input type="range" id="preco_max" name="preco_max" min="0" max="5000" step="50"
                    value="{{ request('preco_max', 5000) }}" class="accent-blue-600">
                <span class="text-xs text-gray-600 dark:text-gray-400">até R$ {{ number_format(request('preco_max', 5000), 0, ',', '.') }}</span>
            </div>

            <div class="flex flex-col gap-1">
                <label for="ordem" class="text-xs text-gray-500 dark:text-gray-400">Ordenar por</label>
                <select id="ordem" name="ordem"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900">
                    <option value="recentes" @selected(request('ordem') === 'recentes')>Mais recentes</option>
                    <option value="menor_preco" @selected(request('ordem') === 'menor_preco')>Menor preço</option>
                    <option value="nome" @selected(request('ordem') === 'nome')>Nome A–Z</option>
                </select>
            </div>

            <button type="submit"
                class="rounded-md bg-gray-900 px-3 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">
                Filtrar
            </button>
        </form>
    </aside>

    <main class="p-6">

        <!-- Cabeçalho -->
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-xl font-medium">Produtos</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $produtos->count() }} produtos cadastrados</p>
            </div>

            <a href="/produtos/create"
                class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">
                + Novo produto
            </a>
        </div>

        <!-- Mensagem de sucesso -->
        @if (session('msg'))
            <p class="mb-6 rounded-md bg-green-50 p-3 text-sm text-green-800 dark:bg-green-950 dark:text-green-300">
                {{ session('msg') }}
            </p>
        @endif

        <!-- Produtos -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($produtos as $produto)
                <article class="flex flex-col gap-2 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                    <h3 class="font-medium">{{ $produto->nome }}</h3>

                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $produto->descricao }}</p>

                    <div class="mt-auto flex items-baseline justify-between pt-2">
                        <span class="font-medium">
                            R$ {{ number_format($produto->preco, 2, ',', '.') }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $produto->quantidade }} un.</span>
                    </div>
                </article>
            @empty
                <p class="col-span-full text-sm text-gray-500 dark:text-gray-400">Nenhum produto cadastrado.</p>
            @endforelse
        </div>

    </main>

    <!-- Altera o tema e salva a escolha -->
    <script>
        document.getElementById('botao-tema').addEventListener('click', () => {
            const escuro = document.documentElement.classList.toggle('dark');
            localStorage.setItem('tema', escuro ? 'escuro' : 'claro');
        });
    </script>
</body>

</html>
