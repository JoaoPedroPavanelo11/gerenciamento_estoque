<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo') · Gerenciador de Estoque</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen text-gray-900">

    <!-- Mesmo fundo da pagina inicial, com o branco ocupando um pouco mais de espaço para o formulario -->
    <div class="fixed inset-0 -z-10 bg-white" aria-hidden="true">
        <div class="absolute inset-0 bg-[url('/imgs/img1-bg.webp')] bg-cover bg-center"></div>
        <div class="absolute inset-0 bg-linear-to-r from-white via-white/85 to-transparent from-45% via-55%"></div>
        <!-- No celular a imagem fica atras do formulario, entao o branco cobre tudo -->
        <div class="absolute inset-0 bg-white/90 md:hidden"></div>
    </div>

    <header>
        <div class="mx-4 mt-4 sticky top-4 z-50">
            <nav class="flex justify-between items-center gap-4 backdrop-blur-md px-5 md:px-10 py-3 rounded-full border shadow-lg shadow-black/5">
                <a href="/" class="whitespace-nowrap font-semibold hover:bg-blue-500 hover:-translate-y-0.5 transition rounded-full px-3">Gerenciador de Estoque</a>
                @yield('nav')
            </nav>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-6 pt-12 pb-16">
        @yield('conteudo')
    </main>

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
