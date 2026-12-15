<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciador de Estoque · Controle de entradas, saídas e estoque baixo</title>
    <meta name="description" content="Cadastre produtos, registre entradas e saídas com motivo e veja na hora o que está acabando. Abaixo de 10 unidades, o produto vira alerta no painel.">
    <meta name="theme-color" content="#f4f3f0">
    @include('partials.tema-script')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-fundo font-sans text-tinta">

    {{-- Barra do topo: fica fixa e ganha fundo quando a página rola --}}
    <header data-topo class="nav fixed inset-x-0 top-0 z-50 transition-colors duration-300">
        <div class="wrap relative flex h-20 items-center justify-between gap-4">
            <a href="#conteudo" class="absolute left-0 top-3 z-[60] -translate-y-24 rounded-full bg-marca px-5 py-3 text-sobre-marca focus:translate-y-0">Pular para o conteúdo</a>
            <a href="/" class="titulo text-[1.35rem] leading-[1.05] sm:text-[1.65rem]" aria-label="Gerenciador de Estoque, página inicial">
                Gerenciador <span class="destaque">de Estoque</span>
            </a>

            <nav aria-label="Principal" class="flex items-center gap-2 md:gap-6">
                <a href="#movimentar" class="link-traco hidden py-3 text-[0.95rem] lg:inline">Como funciona</a>
                <a href="#recursos" class="link-traco hidden py-3 text-[0.95rem] lg:inline">Recursos</a>
                @include('partials.botao-tema')
                @auth
                    <a href="/produtos" class="botao-contorno !min-h-11 !px-5 !text-[1.05rem]">Meu estoque</a>
                @else
                    <a href="/login" class="botao-contorno !min-h-11 !px-5 !text-[1.05rem]">Entrar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="conteudo">

        {{-- 1. Topo: o que é, para quem, e o fato principal (o alerta de 10 unidades) --}}
        <section class="tela">
            <div class="wrap grid h-full grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-x-6">

                <div class="lg:col-span-6 lg:pr-10" data-entrar>
                    <p class="mb-6 inline-flex items-center gap-2 rounded-full border border-linha px-4 py-2 text-sm text-suave">
                        <span class="size-2 shrink-0 rounded-full bg-baixo" aria-hidden="true"></span>
                        Abaixo de 10 unidades, o produto vira alerta no painel
                    </p>

                    <h1 class="titulo text-[3.1rem] sm:text-[4.2rem] xl:text-[5.4rem]">
                        Controle de estoque para quem
                        <span class="destaque whitespace-nowrap" data-digita="vende|repõe|confere|vende">vende</span><span class="cursor-digitando" aria-hidden="true" data-cursor></span>
                        todo dia.
                    </h1>

                    <p class="mt-6 max-w-[34rem] text-lg leading-relaxed text-suave">
                        Cadastre seus produtos, registre cada entrada e saída com o motivo
                        e saiba na hora o que está acabando, sem planilha.
                    </p>

                    <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                        @auth
                            <a href="/produtos" class="botao">Abrir meu estoque</a>
                            <a href="/produtos/create" class="botao-contorno">Cadastrar um produto</a>
                        @else
                            <a href="/cadastro" class="botao">Criar minha conta</a>
                            <a href="#movimentar" class="botao-contorno">Ver como funciona</a>
                        @endauth
                    </div>
                </div>

                <div class="relative hidden h-[520px] sm:block lg:col-span-6 lg:h-full" data-entrar>
                    <div class="foto-zoom h-full overflow-hidden rounded-[28px]">
                        <img src="/imgs/estoque/armazem-960.webp"
                            srcset="/imgs/estoque/armazem-500.webp 500w, /imgs/estoque/armazem-960.webp 960w"
                            sizes="(max-width: 1023px) 100vw, 50vw" width="960" height="750"
                            alt="Galpão com prateleiras altas cheias de caixas e uma empilhadeira no corredor"
                            class="size-full object-cover" fetchpriority="high">
                    </div>

                    {{-- Cartão de produto por cima da foto, como ele aparece no sistema --}}
                    <div class="absolute bottom-5 left-5 right-5 rounded-2xl border border-linha bg-superficie/95 p-4 shadow-[0_18px_40px_-20px_rgba(0,0,0,.45)] backdrop-blur sm:right-auto sm:w-[320px]">
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-medium">Parafuso sextavado M8</p>
                            <span class="shrink-0 rounded-full bg-baixo/15 px-2.5 py-1 text-xs font-medium text-baixo">Estoque baixo</span>
                        </div>
                        <p class="mt-1 text-sm text-suave">Ferragens · 7 un.</p>
                        <div class="relative mt-3 h-1.5 rounded-full bg-linha">
                            <div class="h-full w-[35%] rounded-full bg-baixo"></div>
                            <span class="absolute -top-1 left-1/2 h-3.5 w-px bg-tinta/50" aria-hidden="true"></span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. O que o sistema faz, em texto corrido, com a foto ao lado --}}
        <section id="sobre" class="tela">
            <div class="wrap grid h-full grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-x-6">
                <div class="lg:col-span-6 lg:pr-10">
                    <h2 class="titulo text-[2.6rem] sm:text-[3.4rem] xl:text-[4.4rem]">
                        Aqui, o estoque é pensado <span class="destaque">como um todo</span>.
                    </h2>
                    <p class="mt-7 text-lg leading-relaxed text-suave">
                        Cada produto tem nome, categoria, preço, custo e quantidade. A quantidade só muda
                        por uma movimentação: entrou por compra, saiu por venda, voltou de um cliente.
                        Assim o número da tela é sempre o número da prateleira.
                    </p>
                    <p class="mt-5 text-lg leading-relaxed text-suave">
                        Precisa mostrar o estoque para outra empresa? Gere uma chave de acesso e ela vê
                        os seus produtos, sem poder mexer no seu histórico.
                    </p>
                    <a href="#movimentar" class="botao-contorno mt-9">Ver uma movimentação</a>
                </div>

                <div class="foto-zoom h-[320px] overflow-hidden rounded-[28px] sm:h-[440px] lg:col-span-6 lg:h-full">
                    <img src="/imgs/estoque/automatizado-960.webp"
                        srcset="/imgs/estoque/automatizado-500.webp 500w, /imgs/estoque/automatizado-960.webp 960w, /imgs/estoque/automatizado.webp 1280w"
                        sizes="(max-width: 1023px) 200vw, 90vw" width="1280" height="719"
                        alt="Corredor de estantes metálicas com paletes andando numa esteira"
                        class="size-full object-cover" loading="lazy" decoding="async">
                </div>
            </div>
        </section>

        {{-- 3. Interativo: a pessoa registra entradas e saídas e vê o estoque reagir --}}
        <section id="movimentar" class="tela bg-superficie">
            <div class="wrap grid grid-cols-1 items-start gap-12 lg:grid-cols-12 lg:gap-x-6">

                <div class="lg:col-span-5">
                    <h2 class="titulo text-[2.6rem] sm:text-[3.4rem] xl:text-[4.4rem]">
                        Movimentação de estoque, <span class="destaque">registrada</span>.
                    </h2>
                    <p class="mt-7 text-lg leading-relaxed text-suave">
                        Teste aqui do lado. Escolha entrada ou saída, o motivo e a quantidade.
                        O número, a barra e a situação mudam como no sistema.
                    </p>

                    <dl class="mt-10 grid grid-cols-3 gap-4 border-t border-linha pt-6">
                        <div>
                            <dt class="text-sm text-suave">Em estoque</dt>
                            <dd class="mt-1 text-sm font-medium text-ok">10 ou mais</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-suave">Estoque baixo</dt>
                            <dd class="mt-1 text-sm font-medium text-baixo">1 a 9</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-suave">Esgotado</dt>
                            <dd class="mt-1 text-sm font-medium text-esgotado">0</dd>
                        </div>
                    </dl>
                </div>

                {{-- O simulador: tudo aqui é de mentira e fica só no navegador --}}
                <div class="rounded-[28px] border border-linha bg-fundo p-6 sm:p-8 lg:col-span-6 lg:col-start-7" data-simulador>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm text-suave">Utilidades · Caixa organizadora 20 L</p>
                            <p class="mt-2 flex items-baseline gap-2">
                                <span class="titulo text-[2.6rem] leading-none tabular-nums" data-quantidade aria-live="polite">14</span>
                                <span class="text-suave">unidades</span>
                            </p>
                        </div>
                        <span class="mt-1 shrink-0 rounded-full px-3 py-1.5 text-sm font-medium transition-colors" data-situacao>Em estoque</span>
                    </div>

                    <div class="relative mt-6 h-2 rounded-full bg-linha" aria-hidden="true">
                        <div class="h-full rounded-full transition-[width,background-color] duration-500" data-barra></div>
                        <span class="absolute -top-1.5 h-5 w-px bg-tinta/60" style="left: 33.33%"></span>
                    </div>
                    <p class="mt-3 text-xs text-suave" style="padding-left: calc(33.33% - 2.2rem)" aria-hidden="true">mínimo 10</p>

                    <form class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2" data-form-simulador novalidate>
                        <fieldset class="sm:col-span-2">
                            <legend class="mb-2 text-sm text-suave">Tipo</legend>
                            <div class="grid grid-cols-2 gap-2 rounded-full border border-linha p-1">
                                <label class="cursor-pointer">
                                    <input type="radio" name="tipo" value="entrada" class="peer sr-only" checked>
                                    <span class="flex min-h-11 items-center justify-center rounded-full transition peer-checked:bg-marca peer-checked:text-sobre-marca peer-focus-visible:outline-2 peer-focus-visible:outline-marca">+ Entrada</span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="tipo" value="saida" class="peer sr-only">
                                    <span class="flex min-h-11 items-center justify-center rounded-full transition peer-checked:bg-marca peer-checked:text-sobre-marca peer-focus-visible:outline-2 peer-focus-visible:outline-marca">− Saída</span>
                                </label>
                            </div>
                        </fieldset>

                        <label class="flex flex-col gap-2">
                            <span class="text-sm text-suave">Motivo</span>
                            <select name="motivo" data-motivo class="min-h-12 rounded-xl border border-linha bg-superficie px-4"></select>
                        </label>

                        <label class="flex flex-col gap-2">
                            <span class="text-sm text-suave">Quantidade</span>
                            <input type="number" name="quantidade" value="3" min="1" max="99" inputmode="numeric"
                                class="min-h-12 rounded-xl border border-linha bg-superficie px-4 tabular-nums">
                        </label>

                        <p class="min-h-5 text-sm text-esgotado sm:col-span-2" data-erro role="alert"></p>

                        <button type="submit" class="botao sm:col-span-2">Registrar movimentação</button>
                    </form>

                    <ol class="mt-6 flex flex-col divide-y divide-linha border-t border-linha text-sm" data-lista aria-label="Últimas movimentações"></ol>
                </div>
            </div>
        </section>

        {{-- 4. Faixa escura com a foto grande --}}
        <section class="tela bg-faixa !pt-24 text-[#f1efe9]">
            <div class="wrap h-full">
                <div class="foto-zoom relative h-[640px] overflow-hidden rounded-[28px] lg:h-full">
                    <img src="/imgs/estoque/leitor.webp"
                        srcset="/imgs/estoque/leitor-500.webp 500w, /imgs/estoque/leitor-960.webp 960w, /imgs/estoque/leitor.webp 1280w"
                        sizes="(max-width: 639px) 260vw, 100vw" width="1280" height="853"
                        alt="Mão segurando um leitor de código de barras diante de uma prateleira de caixas"
                        class="absolute inset-0 size-full object-cover" loading="lazy" decoding="async">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-black/10" aria-hidden="true"></div>

                    <div class="absolute inset-x-0 bottom-0 p-6 sm:p-10 lg:p-14">
                        <h2 class="titulo max-w-[16ch] text-[2.6rem] sm:text-[3.4rem] xl:text-[4.4rem]">
                            Saída de estoque com <em class="italic text-[#b9e0cd]">motivo</em> e data.
                        </h2>
                        <ul class="mt-8 flex flex-wrap gap-2 text-sm" aria-label="Motivos de saída">
                            @foreach (['Venda', 'Perda / avaria', 'Uso interno', 'Devolução ao fornecedor'] as $motivo)
                                <li class="rounded-full border border-white/40 px-4 py-2 backdrop-blur-sm">{{ $motivo }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        {{-- 5. Momento: frase grande sobre um campo de pontos que reage ao mouse --}}
        <section class="tela relative overflow-hidden">
            <canvas class="absolute inset-0 size-full" data-pontos aria-hidden="true"></canvas>
            <div class="wrap relative flex h-full flex-col justify-between gap-16">
                <h2 class="titulo max-w-[16ch] text-[2.6rem] sm:text-[3.4rem] xl:text-[4.4rem]">
                    Do primeiro cadastro ao relatório em PDF, <span class="destaque">no mesmo lugar</span>.
                </h2>

                <dl class="grid grid-cols-1 gap-6 border-t border-linha pt-8 sm:grid-cols-3">
                    <div>
                        <dt class="titulo text-[2.4rem]">10 un.</dt>
                        <dd class="mt-2 text-suave">o mínimo que acende o alerta de estoque baixo</dd>
                    </div>
                    <div>
                        <dt class="titulo text-[2.4rem]">16</dt>
                        <dd class="mt-2 text-suave">categorias prontas para organizar os produtos</dd>
                    </div>
                    <div>
                        <dt class="titulo text-[2.4rem]">1 chave</dt>
                        <dd class="mt-2 text-suave">para outra empresa consultar o seu estoque</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- 6. Recursos: quatro cartões em duas linhas --}}
        <section id="recursos" class="tela">
            <div class="wrap flex h-full flex-col">
                <h2 class="titulo max-w-[20ch] text-[2.6rem] sm:text-[3.4rem] xl:text-[4.4rem]">
                    Feito para o <span class="destaque">dia a dia</span> do estoque.
                </h2>

                <div class="mt-10 grid min-h-0 flex-1 grid-cols-1 gap-5 md:grid-cols-2 lg:grid-rows-2">

                    <article class="card-sobe flex min-h-0 overflow-hidden rounded-[24px] border border-linha bg-superficie">
                        <div class="foto-zoom hidden w-2/5 shrink-0 sm:block">
                            <img src="/imgs/estoque/prateleiras-500.webp" srcset="/imgs/estoque/prateleiras-500.webp 500w, /imgs/estoque/prateleiras-960.webp 960w"
                                sizes="20vw" width="500" height="362"
                                alt="Prateleiras de loja cheias de produtos enfileirados"
                                class="size-full object-cover" loading="lazy" decoding="async">
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-medium">Painel com a situação de tudo</h3>
                            <p class="mt-2 leading-relaxed text-suave">Em estoque, baixo ou esgotado: o gráfico divide os produtos e cada fatia abre a lista já filtrada.</p>
                        </div>
                    </article>

                    <article class="card-sobe flex min-h-0 overflow-hidden rounded-[24px] border border-linha bg-superficie">
                        <div class="foto-zoom hidden w-2/5 shrink-0 sm:block">
                            <img src="/imgs/estoque/corredor-500.webp" srcset="/imgs/estoque/corredor-500.webp 500w, /imgs/estoque/corredor-960.webp 960w"
                                sizes="20vw" width="500" height="376"
                                alt="Corredor de galpão com paletes e estantes dos dois lados"
                                class="size-full object-cover" loading="lazy" decoding="async">
                        </div>
                        <div class="p-6">
                            <h3 class="text-xl font-medium">16 categorias prontas</h3>
                            <p class="mt-2 leading-relaxed text-suave">Todo produto entra numa categoria. Filtre a lista por ela e veja no painel quantos há em cada uma.</p>
                        </div>
                    </article>

                    {{-- Mini prévia do histórico, desenhada em HTML --}}
                    <article class="card-sobe flex min-h-0 flex-col justify-between gap-4 rounded-[24px] border border-linha bg-superficie p-6 sm:flex-row">
                        <div class="sm:w-1/2">
                            <h3 class="text-xl font-medium">Histórico com antes e depois</h3>
                            <p class="mt-2 leading-relaxed text-suave">Mudou o preço ou a categoria? Fica o valor antigo, o novo e a data.</p>
                        </div>
                        <dl class="self-start rounded-xl border border-linha bg-fundo p-4 text-sm sm:w-1/2" aria-hidden="true">
                            <dt class="text-xs text-suave">Preço</dt>
                            <dd class="mt-1 flex items-center gap-2 tabular-nums"><s class="text-suave">R$ 24,90</s><span>→</span><span class="font-medium">R$ 27,50</span></dd>
                            <dt class="mt-3 text-xs text-suave">Categoria</dt>
                            <dd class="mt-1 flex items-center gap-2"><s class="text-suave">Outros</s><span>→</span><span class="font-medium">Utilidades</span></dd>
                        </dl>
                    </article>

                    {{-- Mini prévia do relatório, desenhada em HTML --}}
                    <article class="card-sobe flex min-h-0 flex-col justify-between gap-4 rounded-[24px] border border-linha bg-superficie p-6 sm:flex-row">
                        <div class="sm:w-1/2">
                            <h3 class="text-xl font-medium">Relatório em PDF</h3>
                            <p class="mt-2 leading-relaxed text-suave">Escolha os produtos, gere o PDF e imprima ou envie para quem precisa.</p>
                        </div>
                        <div class="self-start rounded-xl border border-linha bg-fundo p-4 text-sm sm:w-1/2" aria-hidden="true">
                            <div class="flex justify-between border-b border-linha pb-1.5 font-medium"><span>Produto</span><span>Qtd.</span></div>
                            <div class="flex justify-between py-1"><span>Caixa 20 L</span><span>14</span></div>
                            <div class="flex justify-between py-1"><span>Parafuso M8</span><span class="text-baixo">7</span></div>
                            <div class="flex justify-between py-1"><span>Fita crepe</span><span class="text-esgotado">0</span></div>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </main>

    {{-- 7. Fechamento e rodapé --}}
    <footer class="closing tela bg-superficie">
        <div class="wrap flex h-full flex-col justify-between gap-12">
            <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-x-6">
                <div class="lg:col-span-6 lg:pr-10">
                    <h2 class="titulo text-[2.6rem] sm:text-[3.4rem] xl:text-[4.4rem]">
                        Seu estoque, <span class="destaque">em ordem</span>.
                    </h2>
                    <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                        @auth
                            <a href="/produtos" class="botao">Abrir meu estoque</a>
                        @else
                            <a href="/cadastro" class="botao">Criar minha conta</a>
                            <a href="/login" class="botao-contorno">Entrar na minha conta</a>
                        @endauth
                    </div>
                </div>

                <div class="foto-zoom h-[280px] overflow-hidden rounded-[28px] sm:h-[380px] lg:col-span-6 lg:h-[440px]">
                    <img src="/imgs/estoque/coletor-960.webp"
                        srcset="/imgs/estoque/coletor-500.webp 500w, /imgs/estoque/coletor-960.webp 960w, /imgs/estoque/coletor.webp 1280w"
                        sizes="(max-width: 1023px) 100vw, 50vw" width="1280" height="853"
                        alt="Mãos usando um coletor de dados com teclado e caneta no meio do estoque"
                        class="size-full object-cover" loading="lazy" decoding="async">
                </div>
            </div>

            <div>
                <div class="flex flex-col gap-6 border-t border-linha pt-8 md:flex-row md:items-center md:justify-between">
                    <p class="titulo text-2xl">Gerenciador <span class="destaque">de Estoque</span></p>
                    <nav aria-label="Rodapé" class="flex flex-wrap items-center gap-x-6 gap-y-1">
                        <a href="#movimentar" class="link-traco py-3">Como funciona</a>
                        <a href="#recursos" class="link-traco py-3">Recursos</a>
                        <a href="/produtos" class="link-traco py-3">Produtos</a>
                        @include('partials.botao-tema')
                    </nav>
                </div>
                <p class="mt-6 text-xs leading-relaxed text-suave">
                    Fotos: Axisadman, Cjp24 e Downtowngal (CC BY-SA 3.0); QmcBeQ3G7DZCmY84uPgT e ОператороФФ (CC BY 4.0); IAEA (CC BY-SA 2.0), via Wikimedia Commons.
                </p>
            </div>
        </div>
    </footer>

</body>

</html>
