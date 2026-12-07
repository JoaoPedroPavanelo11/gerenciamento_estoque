<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function criarUsuario(array $dados = []): Usuario
    {
        return Usuario::create(array_merge([
            'nome' => 'Loja Teste',
            'email' => 'loja@teste.com',
            'telefone' => '11999999999',
            'password' => 'senha12345',
        ], $dados));
    }

    public function test_telas_de_login_e_cadastro_abrem(): void
    {
        $this->get('/login')->assertOk()->assertSee('Entrar');
        $this->get('/cadastro')->assertOk()->assertSee('Criar conta');
    }

    public function test_cadastro_cria_usuario_com_senha_criptografada_e_chave(): void
    {
        $this->post('/cadastro', [
            'nome' => 'Mercadinho',
            'email' => 'mercadinho@teste.com',
            'telefone' => '(11) 98765-4321',
            'password' => 'senha12345',
            'password_confirmation' => 'senha12345',
        ])->assertRedirect('/produtos');

        $usuario = Usuario::where('email', 'mercadinho@teste.com')->first();

        $this->assertNotNull($usuario);
        $this->assertNotSame('senha12345', $usuario->password);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/', $usuario->chave_acesso);
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_cadastro_recusa_senhas_diferentes(): void
    {
        $this->post('/cadastro', [
            'nome' => 'Mercadinho',
            'email' => 'mercadinho@teste.com',
            'telefone' => '11999999999',
            'password' => 'senha12345',
            'password_confirmation' => 'outrasenha',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_login_com_senha_certa(): void
    {
        $usuario = $this->criarUsuario();

        $this->post('/login', ['email' => 'loja@teste.com', 'password' => 'senha12345'])
            ->assertRedirect('/produtos');

        $this->assertAuthenticatedAs($usuario);
    }

    public function test_login_com_senha_errada(): void
    {
        $this->criarUsuario();

        $this->post('/login', ['email' => 'loja@teste.com', 'password' => 'errada'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_produtos_exige_login(): void
    {
        $this->get('/produtos')->assertRedirect('/login');
    }

    public function test_logout(): void
    {
        $this->actingAs($this->criarUsuario())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
