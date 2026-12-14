<!DOCTYPE html>
<html lang="pt-BR" class="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Aplica o tema salvo antes da pagina aparecer (evita piscar branco no modo escuro) -->
    <script>
        if (localStorage.getItem('tema') === 'claro') {
            document.documentElement.classList.remove('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('titulo', 'Estoque')</title>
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

        <!-- Menu: o item da pagina atual fica destacado -->
        <nav>
            <ul class="flex flex-col gap-1">
                <li>
                    <a href="/produtos" @class([
                        'block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800',
                        'bg-gray-100 font-medium dark:bg-gray-800' => request()->is('produtos'),
                    ])>Dashboard</a>
                </li>

                <li>
                    <a href="/" class="block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800">Inicio</a>
                </li>

                <li>
                    <a href="/produtos/create" @class([
                        'block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800',
                        'bg-gray-100 font-medium dark:bg-gray-800' => request()->is('produtos/create'),
                    ])>Criar Produtos</a>
                </li>

                <li>
                    <a href="/produtos/historico" @class([
                        'block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800',
                        'bg-gray-100 font-medium dark:bg-gray-800' => request()->is('produtos/historico'),
                    ])>Histórico</a>
                </li>

                <li>
                    <a href="/produtos/relatorio" @class([
                        'block rounded-md px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800',
                        'bg-gray-100 font-medium dark:bg-gray-800' => request()->is('produtos/relatorio'),
                    ])>Gerar relatório</a>
                </li>
            </ul>
        </nav>

        <!-- Parte da barra lateral que muda de pagina para pagina (ex: filtros do /produtos) -->
        @yield('sidebar')

        <!-- Usuario logado -->
        <div class="mt-6 flex items-center justify-between gap-2 border-t border-gray-200 pt-5 dark:border-gray-800">
            <div class="min-w-0">
                <p class="truncate text-sm font-medium">{{ auth()->user()->nome }}</p>
                <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->email }}</p>
            </div>
            <form action="/logout" method="POST">
                @csrf
                <button type="submit"
                    class="rounded-md border border-gray-300 px-2 py-1 text-xs hover:bg-gray-100 dark:border-gray-700 dark:hover:bg-gray-800">Sair</button>
            </form>
        </div>
    </aside>

    <main class="p-6">
        @yield('conteudo')
    </main>

    <!-- Altera o tema e salva a escolha -->
    <script>
        document.getElementById('botao-tema').addEventListener('click', () => {
            const escuro = document.documentElement.classList.toggle('dark');
            localStorage.setItem('tema', escuro ? 'escuro' : 'claro');
        });
    </script>

    <!-- Scripts especificos de cada pagina -->
    @stack('scripts')
</body>

</html>
