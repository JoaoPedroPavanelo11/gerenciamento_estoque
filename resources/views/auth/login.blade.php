@extends('layouts.auth')

@section('titulo', 'Entrar')

@section('nav')
    <a href="/cadastro" class="whitespace-nowrap text-gray-900 md:text-white font-medium hover:bg-green-700 hover:text-white hover:-translate-y-0.5 transition rounded-full px-3">Criar conta</a>
@endsection

@section('conteudo')
    <section class="max-w-sm">
        <h1 class="text-3xl font-bold">Entrar</h1>
        <p class="text-gray-500 mt-2">Acesse o estoque da sua empresa.</p>

        <form action="/login" method="POST" class="mt-8 flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-1">
                <label for="email" class="text-sm font-medium text-gray-700">E-mail</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" autofocus
                    placeholder="voce@empresa.com.br"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none @error('email') border-red-500 @enderror">
                @error('email')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1">
                <div class="flex justify-between">
                    <label for="password" class="text-sm font-medium text-gray-700">Senha</label>
                    <button type="button" data-mostrar-senha="password" class="text-xs text-blue-600 hover:underline">Mostrar</button>
                </div>
                <input type="password" id="password" name="password" autocomplete="current-password"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none @error('password') border-red-500 @enderror">
                @error('password')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="lembrar" value="1" class="accent-green-600" @checked(old('lembrar'))>
                Manter conectado neste computador
            </label>

            <button type="submit" class="self-start bg-green-600 text-white px-10 py-2 rounded-full hover:bg-green-700 transition">
                Entrar
            </button>
        </form>

        <p class="mt-8 border-t border-gray-200 pt-5 text-sm text-gray-500">
            Ainda não tem conta?
            <a href="/cadastro" class="font-medium text-blue-600 hover:underline">Cadastre sua empresa</a>
        </p>
    </section>
@endsection
