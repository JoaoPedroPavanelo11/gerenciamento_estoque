@extends('layouts.auth')

@section('titulo', 'Entrar')
@section('foto', '/imgs/estoque/corredor.webp')
@section('frase')
    O número da tela é o número da <em class="italic text-[#b9e0cd]">prateleira</em>.
@endsection

@section('nav')
    <a href="/cadastro" class="botao-contorno botao-p whitespace-nowrap">Criar conta</a>
@endsection

@section('conteudo')
    <section class="w-full max-w-sm">
        <h1 class="titulo text-[3rem] sm:text-[3.6rem]">Entrar</h1>
        <p class="mt-3 text-suave">Acesse o estoque da sua empresa.</p>

        <form action="/login" method="POST" class="mt-10 flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-1.5">
                <label for="email" class="rotulo">E-mail</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" autofocus
                    placeholder="voce@empresa.com.br"
                    class="campo @error('email') campo-erro @enderror">
                @error('email')
                    <p class="texto-erro">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between">
                    <label for="password" class="rotulo">Senha</label>
                    <button type="button" data-mostrar-senha="password" class="link min-h-8 text-sm">Mostrar</button>
                </div>
                <input type="password" id="password" name="password" autocomplete="current-password"
                    class="campo @error('password') campo-erro @enderror">
                @error('password')
                    <p class="texto-erro">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex min-h-11 items-center gap-3 text-sm text-suave">
                <input type="checkbox" name="lembrar" value="1" class="size-4 accent-[var(--c-marca)]" @checked(old('lembrar'))>
                Manter conectado neste computador
            </label>

            <button type="submit" class="botao mt-2 w-full">Entrar</button>
        </form>

        <p class="mt-10 border-t border-linha pt-6 text-sm text-suave">
            Ainda não tem conta?
            <a href="/cadastro" class="link font-medium">Cadastre sua empresa</a>
        </p>
    </section>
@endsection
