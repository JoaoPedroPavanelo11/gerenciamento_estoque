<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f4f3f0">
    @include('partials.tema-script')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('titulo', 'Estoque') · Gerenciador de Estoque</title>
</head>

@php
    // Visual dos itens do menu: o da página atual fica destacado no verde da marca
    $item = 'flex min-h-11 items-center rounded-full px-4 text-[0.95rem] transition hover:bg-fundo hover:translate-x-0.5';
    $ativo = 'bg-marca/10 font-medium text-marca hover:bg-marca/15';
@endphp

<body class="min-h-svh bg-fundo font-sans text-tinta lg:grid lg:grid-cols-[272px_1fr]">
    <a href="#conteudo" class="fixed left-4 top-4 z-[60] -translate-y-24 rounded-full bg-marca px-5 py-3 text-sobre-marca focus:translate-y-0">Pular para o conteúdo</a>

    <aside class="border-b border-linha bg-superficie px-5 py-4 lg:sticky lg:top-0 lg:h-svh lg:overflow-y-auto lg:border-b-0 lg:border-r lg:py-5">
        <div class="flex items-center justify-between gap-3 lg:mb-6">
            <a href="/" class="titulo text-[1.45rem] leading-[1.05]" aria-label="Gerenciador de Estoque, página inicial">
                Gerenciador <span class="destaque">de Estoque</span>
            </a>
            <div class="flex items-center gap-2">
                @include('partials.botao-tema')
                {{-- No celular o menu e os filtros ficam escondidos atrás desse botão, para os produtos aparecerem primeiro --}}
                <button type="button" id="abrir-menu" aria-controls="menu-lateral" aria-expanded="{{ $errors->has('chave') ? 'true' : 'false' }}"
                    class="botao-contorno botao-p lg:hidden">{{ $errors->has('chave') ? 'Fechar' : 'Menu' }}</button>
            </div>
        </div>

        {{-- O erro da chave de acesso fica nessa parte, então ela já vem aberta quando tem erro --}}
        <div id="menu-lateral" @class(['mt-5 lg:mt-0 lg:block', 'hidden' => ! $errors->has('chave')])>

            <!-- Menu: o item da pagina atual fica destacado -->
            <nav aria-label="Menu do sistema">
                <ul class="flex flex-wrap gap-1 lg:flex-col">
                    <li>
                        <a href="/produtos" @class([$item, $ativo => request()->is('produtos')])>Dashboard</a>
                    </li>

                    <li>
                        <a href="/" class="{{ $item }}">Inicio</a>
                    </li>

                    <li>
                        <a href="/produtos/create" @class([$item, $ativo => request()->is('produtos/create')])>Criar Produtos</a>
                    </li>

                    <li>
                        <a href="/fornecedores" @class([$item, $ativo => request()->is('fornecedores*')])>Fornecedores</a>
                    </li>

                    <li>
                        <a href="/produtos/lixeira" @class([$item, $ativo => request()->is('produtos/lixeira')])>Lixeira</a>
                    </li>

                    <li>
                        <a href="/produtos/historico" @class([$item, $ativo => request()->is('produtos/historico')])>Histórico</a>
                    </li>

                    <li>
                        <a href="/produtos/relatorio" @class([$item, $ativo => request()->is('produtos/relatorio')])>Gerar relatório</a>
                    </li>
                </ul>
            </nav>

            <!-- Parte da barra lateral que muda de pagina para pagina (ex: filtros do /produtos) -->
            @yield('sidebar')

            <!-- Usuario logado -->
            <div class="mt-8 flex items-center justify-between gap-2 border-t border-linha pt-5">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ auth()->user()->nome }}</p>
                    <p class="truncate text-xs text-suave">{{ auth()->user()->email }}</p>
                </div>
                <form action="/logout" method="POST">
                    @csrf
                    <button type="submit" class="botao-contorno botao-p">Sair</button>
                </form>
            </div>
        </div>
    </aside>

    <main id="conteudo" class="min-w-0 px-5 py-8 md:px-10 lg:py-10 xl:px-14">
        <div class="mx-auto max-w-[1240px]" data-entrar>
            @yield('conteudo')
        </div>
    </main>

    <script>
        const abrirMenu = document.getElementById('abrir-menu');
        const menuLateral = document.getElementById('menu-lateral');

        abrirMenu.addEventListener('click', () => {
            const aberto = menuLateral.classList.toggle('hidden') === false;
            abrirMenu.setAttribute('aria-expanded', aberto);
            abrirMenu.textContent = aberto ? 'Fechar' : 'Menu';
        });
    </script>

    <!-- Scripts especificos de cada pagina -->
    @stack('scripts')
</body>

</html>
