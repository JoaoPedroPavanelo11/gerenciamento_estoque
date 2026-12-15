@extends('layouts.auth')

@section('titulo', 'Criar conta')
@section('foto', '/imgs/estoque/prateleiras.webp')
@section('frase')
    Cada conta com o seu <em class="italic text-[#b9e0cd]">próprio</em> estoque.
@endsection

@section('nav')
    <a href="/login" class="botao-contorno botao-p whitespace-nowrap">Entrar</a>
@endsection

@section('conteudo')
    <section class="w-full max-w-md">
        <h1 class="titulo text-[3rem] sm:text-[3.6rem]">Criar conta</h1>
        <p class="mt-3 text-suave">
            Cada conta tem o seu próprio estoque. <br>
            Ninguém vê os seus produtos sem a sua chave de acesso.
        </p>

        <form action="/cadastro" method="POST" class="mt-10 flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-1.5">
                <label for="nome" class="rotulo">Nome ou empresa</label>
                <input type="text" id="nome" name="nome" value="{{ old('nome') }}" autocomplete="organization" autofocus
                    placeholder="Ex: Mercadinho São Jorge"
                    class="campo @error('nome') campo-erro @enderror">
                @error('nome')
                    <p class="texto-erro">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-[1fr_11rem]">
                <div class="flex flex-col gap-1.5">
                    <label for="email" class="rotulo">E-mail</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                        placeholder="voce@empresa.com.br"
                        class="campo @error('email') campo-erro @enderror">
                    @error('email')
                        <p class="texto-erro">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="telefone" class="rotulo">Telefone</label>
                    <input type="tel" id="telefone" name="telefone" value="{{ old('telefone') }}" autocomplete="tel"
                        inputmode="tel" maxlength="20" placeholder="(11) 98765-4321"
                        class="campo @error('telefone') campo-erro @enderror">
                    @error('telefone')
                        <p class="texto-erro">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password" class="rotulo">Senha</label>
                        <button type="button" data-mostrar-senha="password" class="link min-h-8 text-sm">Mostrar</button>
                    </div>
                    <input type="password" id="password" name="password" autocomplete="new-password"
                        class="campo @error('password') campo-erro @enderror">
                </div>

                <div class="flex flex-col gap-1.5">
                    <div class="flex min-h-8 items-center">
                        <label for="password_confirmation" class="rotulo">Repita a senha</label>
                    </div>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                        class="campo">
                </div>
            </div>

            @error('password')
                <p class="-mt-2 texto-erro">{{ $message }}</p>
            @else
                <p class="-mt-2 text-xs text-suave">Mínimo de 8 caracteres.</p>
            @enderror

            <button type="submit" class="botao mt-2 w-full">Criar conta</button>
        </form>

        <p class="mt-10 border-t border-linha pt-6 text-sm text-suave">
            Já tem conta?
            <a href="/login" class="link font-medium">Entrar</a>
        </p>
    </section>
@endsection
