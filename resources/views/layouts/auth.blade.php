<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo') · Gerenciador de Estoque</title>
    <meta name="theme-color" content="#f4f3f0">
    @include('partials.tema-script')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-svh bg-fundo font-sans text-tinta">

    <div class="grid min-h-svh grid-cols-1 lg:grid-cols-2">

        {{-- Lado do formulário --}}
        <div class="flex flex-col px-6 py-6 md:px-12 xl:px-20">
            <header class="flex items-center justify-between gap-4">
                <a href="/" class="titulo text-[1.35rem] leading-[1.05] sm:text-[1.65rem]" aria-label="Gerenciador de Estoque, página inicial">
                    Gerenciador <span class="destaque">de Estoque</span>
                </a>
                <nav aria-label="Conta" class="flex items-center gap-2 sm:gap-4">
                    @include('partials.botao-tema')
                    @yield('nav')
                </nav>
            </header>

            <main class="flex flex-1 items-center py-12" data-entrar>
                @yield('conteudo')
            </main>
        </div>

        {{-- Lado da foto (some no celular) --}}
        <div class="relative hidden p-4 lg:block">
            <div class="foto-zoom sticky top-4 h-[calc(100svh-2rem)] overflow-hidden rounded-[28px]">
                <img src="@yield('foto', '/imgs/estoque/corredor.webp')" width="1280" height="962" alt=""
                    class="size-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent" aria-hidden="true"></div>
                <p class="titulo absolute inset-x-0 bottom-0 max-w-[16ch] p-10 text-[2.6rem] text-[#f1efe9] xl:text-[3.2rem]">
                    @yield('frase', 'O número da tela é o número da prateleira.')
                </p>
            </div>
        </div>
    </div>

    <!-- Botao de mostrar/esconder senha -->
    <script>
        document.querySelectorAll('[data-mostrar-senha]').forEach((botao) => {
            const campo = document.getElementById(botao.dataset.mostrarSenha);

            botao.addEventListener('click', () => {
                const escondida = campo.type === 'password';
                campo.type = escondida ? 'text' : 'password';
                botao.textContent = escondida ? 'Esconder' : 'Mostrar';
            });
        });
    </script>
</body>

</html>
