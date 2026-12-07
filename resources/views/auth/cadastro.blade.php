@extends('layouts.auth')

@section('titulo', 'Criar conta')

@section('nav')
    <a href="/login" class="whitespace-nowrap text-gray-900 md:text-white font-medium hover:bg-green-700 hover:text-white hover:-translate-y-0.5 transition rounded-full px-3">Entrar</a>
@endsection

@section('conteudo')
    <section class="max-w-md">
        <h1 class="text-3xl font-bold">Criar conta</h1>
        <p class="text-gray-500 mt-2">
            Cada conta tem o seu próprio estoque. <br>
            Ninguém vê os seus produtos sem a sua chave de acesso.
        </p>

        <form action="/cadastro" method="POST" class="mt-8 flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-1">
                <label for="nome" class="text-sm font-medium text-gray-700">Nome ou empresa</label>
                <input type="text" id="nome" name="nome" value="{{ old('nome') }}" autocomplete="organization" autofocus
                    placeholder="Ex: Mercadinho São Jorge"
                    class="rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none @error('nome') border-red-500 @enderror">
                @error('nome')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-[1fr_11rem]">
                <div class="flex flex-col gap-1">
                    <label for="email" class="text-sm font-medium text-gray-700">E-mail</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email"
                        placeholder="voce@empresa.com.br"
                        class="rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none @error('email') border-red-500 @enderror">
                    @error('email')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1">
                    <label for="telefone" class="text-sm font-medium text-gray-700">Telefone</label>
                    <input type="tel" id="telefone" name="telefone" value="{{ old('telefone') }}" autocomplete="tel"
                        inputmode="tel" maxlength="20" placeholder="(11) 98765-4321"
                        class="rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none @error('telefone') border-red-500 @enderror">
                    @error('telefone')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <div class="flex justify-between">
                        <label for="password" class="text-sm font-medium text-gray-700">Senha</label>
                        <button type="button" data-mostrar-senha="password" class="text-xs text-blue-600 hover:underline">Mostrar</button>
                    </div>
                    <input type="password" id="password" name="password" autocomplete="new-password"
                        class="rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none @error('password') border-red-500 @enderror">
                </div>

                <div class="flex flex-col gap-1">
                    <label for="password_confirmation" class="text-sm font-medium text-gray-700">Repita a senha</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                        class="rounded-md border border-gray-300 bg-white px-3 py-2 focus:border-blue-500 focus:outline-none">
                </div>
            </div>

            @error('password')
                <p class="-mt-3 text-sm text-red-600">{{ $message }}</p>
            @else
                <p class="-mt-3 text-xs text-gray-500">Mínimo de 8 caracteres.</p>
            @enderror

            <button type="submit" class="self-start bg-green-600 text-white px-10 py-2 rounded-full hover:bg-green-700 transition">
                Criar conta
            </button>
        </form>

        <p class="mt-8 border-t border-gray-200 pt-5 text-sm text-gray-500">
            Já tem conta?
            <a href="/login" class="font-medium text-blue-600 hover:underline">Entrar</a>
        </p>
    </section>
@endsection
