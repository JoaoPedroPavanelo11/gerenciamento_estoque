<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    public function test_no_celular_o_menu_comeca_fechado(): void
    {
        $this->actingAs($this->usuario)->get('/produtos')
            ->assertSee('id="abrir-menu"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('id="menu-lateral" class="mt-5 lg:mt-0 lg:block hidden"', false);
    }

    public function test_menu_ja_vem_aberto_quando_a_chave_de_acesso_deu_erro(): void
    {
        $this->actingAs($this->usuario)
            ->from('/produtos')
            ->followingRedirects()
            ->post('/empresas/acessar', ['chave' => 'ERRAD-AAAAA'])
            ->assertSee('Chave de acesso inválida.')
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('id="menu-lateral" class="mt-5 lg:mt-0 lg:block"', false);
    }
}
