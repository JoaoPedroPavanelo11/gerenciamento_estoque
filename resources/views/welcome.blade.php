<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciador de Estoque</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    <!-- Isso aqui é da imagem que aparece no fundo-->
    <div class="fixed inset-0 -z-10 bg-white" aria-hidden="true">
        <div class="absolute inset-0 bg-[url('/imgs/img1-bg.webp')] bg-cover bg-center opacity-100"></div>
        <div class="absolute inset-0 bg-linear-to-r from-white via-white/80 to-transparent from-40% via-50%"></div>
    </div>

    <header>
        <div class="mx-4 mt-4 sticky top-4 z-50">
            <nav class="flex justify-between items-center backdrop-blur-md px-10 py-3 rounded-full border shadow-lg shadow-black/5">
                <a href="/" class="font-semibold hover:bg-blue-500 hover:-translate-y-0.5 transition rounded-full px-3">Gerenciador de Estoque</a>
                <div class="flex items-center gap-4">
                    <a href="/produtos" class="text-white font-medium hover:bg-green-700 hover:-translate-y-0.5 transition rounded-full px-3">Produtos</a>

                    @auth
                        <!-- Logado: mostra o nome e o botao de sair -->
                        <span class="text-sm text-white/80">{{ auth()->user()->nome }}</span>
                        <form action="/logout" method="POST">
                            @csrf
                            <button type="submit" class="text-sm text-white font-medium border border-white/60 hover:bg-white/20 transition rounded-full px-4 py-1">Sair</button>
                        </form>
                    @else
                        <a href="/login" class="bg-blue-600 text-white font-medium hover:bg-blue-700 hover:-translate-y-0.5 transition rounded-full px-5 py-1">Entrar</a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main class="max-w-5xl mx-auto p-6">

        <section id="inicio">
            <h1 class="text-3xl font-bold">Estoque</h1>
            <p class="text-gray-500 mt-2">
                Gerencie seus produtos de forma simples <br>
                Faça todo o gerenciamento rapido e organizado
            </p>
            <a href="/produtos/create" class="inline-block mt-4 bg-green-600 text-white px-10 py-2 rounded-full px-3">Cadastre um Produto</a>
            @guest
                <a href="/login" class="inline-block mt-4 ml-2 border border-blue-600 text-blue-600 hover:bg-blue-600 hover:text-white transition px-8 py-2 rounded-full">Entrar na minha conta</a>
            @endguest
        </section>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8">

            <div class="bg-white/40 backdrop-blur border-white/60 border rounded-sm p-5"> <!--Aqui faz o efeito de box de vidro -->
                <p class="text-sm text-gray-500">Produtos Cadastrados</p>
                <p class="text-3xl font-bold mt-2">12</p>
            </div>

            <div class="bg-white/30 backdrop-blur border-white/60 border rounded-sm p-5">
                <p class="text-sm text-gray-500">Unidades em estoque</p>
                <p class="text-3xl font-bold mt-2">20</p>
            </div>

            <div class="bg-white/10 backdrop-blur border-white/60 border rounded-sm p-5">
                <p class="text-sm text-gray-700">Valor do estoque</p>
                <p class="text-3xl font-bold mt-2">R$ 4.329,00</p>
            </div>
        </div>

    </main>
</body>

</html>