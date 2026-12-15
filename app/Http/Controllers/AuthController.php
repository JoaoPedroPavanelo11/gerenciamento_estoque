<?php

namespace App\Http\Controllers;

use App\Conta\Aplicacao\DarBoasVindas;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login()
    {
        return view('auth.login');
    }

    public function entrar(Request $request)
    {
        $credenciais = $request->validate(
            [
                'email' => 'required|email',
                'password' => 'required|string',
            ],
            [
                'email.required' => 'Informe o seu e-mail.',
                'email.email' => 'Esse e-mail não parece válido.',
                'password.required' => 'Informe a sua senha.',
            ]
        );

        // Confere e-mail e senha (a senha é comparada com o hash salvo no banco)
        if (! Auth::attempt($credenciais, $request->boolean('lembrar'))) {
            return back()
                ->withErrors(['email' => 'E-mail ou senha incorretos.'])
                ->onlyInput('email');
        }

        // Gera uma sessão nova para evitar session fixation
        $request->session()->regenerate();

        return redirect()->intended('/produtos');
    }

    public function cadastro()
    {
        return view('auth.cadastro');
    }

    public function cadastrar(Request $request, DarBoasVindas $darBoasVindas)
    {
        $validated = $request->validate(
            [
                'nome' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:usuarios,email',
                'telefone' => 'required|string|max:20',
                'password' => 'required|string|min:8|confirmed',
            ],
            [
                'nome.required' => 'Informe o seu nome ou o nome da empresa.',
                'email.required' => 'Informe um e-mail.',
                'email.email' => 'Esse e-mail não parece válido.',
                'email.unique' => 'Já existe uma conta com esse e-mail.',
                'telefone.required' => 'Informe um telefone para contato.',
                'telefone.max' => 'O telefone pode ter no máximo 20 caracteres.',
                'password.required' => 'Crie uma senha.',
                'password.min' => 'A senha precisa ter pelo menos 8 caracteres.',
                'password.confirmed' => 'As senhas não são iguais.',
            ]
        );

        // O cast 'hashed' do model já criptografa a senha
        $usuario = Usuario::create($validated);

        $darBoasVindas->executar($usuario->nome, $usuario->email);

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect('/produtos')->with('msg', 'Conta criada! Esse é o seu estoque.');
    }

    public function sair(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
