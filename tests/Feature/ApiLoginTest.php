<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiLoginTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    public function test_login_devolve_um_token(): void
    {
        $resposta = $this->postJson('/api/login', ['email' => 'loja@teste.com', 'password' => 'senha12345', 'dispositivo' => 'celular']);

        $resposta->assertCreated()->assertJsonStructure(['token']);
        $this->assertSame('celular', $this->usuario->tokens()->sole()->name);
    }

    public function test_senha_errada_nao_gera_token(): void
    {
        $this->postJson('/api/login', ['email' => 'loja@teste.com', 'password' => 'errada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'E-mail ou senha incorretos.']);

        $this->assertSame(0, $this->usuario->tokens()->count());
    }

    public function test_logout_apaga_so_o_token_usado(): void
    {
        $celular = $this->usuario->createToken('celular')->plainTextToken;
        $this->usuario->createToken('notebook');

        $this->withToken($celular)->postJson('/api/logout')->assertNoContent();

        $this->assertSame(['notebook'], $this->usuario->tokens()->pluck('name')->all());
    }

    public function test_sem_token_a_api_responde_401(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
