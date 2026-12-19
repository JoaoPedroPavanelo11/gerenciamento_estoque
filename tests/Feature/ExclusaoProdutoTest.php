<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExclusaoProdutoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    private Produto $cimento;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->cimento = $this->usuario->produtos()->create(['nome' => 'Cimento', 'preco' => 39, 'quantidade' => 5]);
    }

    public function test_card_mostra_lixeira_e_aviso_de_confirmacao_para_o_dono(): void
    {
        $this->actingAs($this->usuario)->get('/produtos')
            ->assertOk()
            ->assertSee("data-excluir-url=\"/produtos/{$this->cimento->id}\"", false)
            ->assertSee('id="modal-excluir"', false)
            ->assertSee('Sim, excluir')
            ->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_excluir_manda_o_produto_para_a_lixeira(): void
    {
        $this->actingAs($this->usuario)
            ->delete("/produtos/{$this->cimento->id}")
            ->assertRedirect('/produtos')
            ->assertSessionHas('msg', '"Cimento" foi para a lixeira.');

        $this->assertSoftDeleted($this->cimento);
        $this->get('/produtos')->assertViewHas('produtos', fn ($produtos) => $produtos->isEmpty());
    }

    public function test_exclui_somente_o_produto_escolhido(): void
    {
        $areia = $this->usuario->produtos()->create(['nome' => 'Areia', 'preco' => 10, 'quantidade' => 3]);

        $this->actingAs($this->usuario)->delete("/produtos/{$this->cimento->id}");

        $this->assertDatabaseHas('produtos', ['id' => $areia->id]);
    }

    public function test_nao_exclui_produto_de_outro_usuario(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->actingAs($outro)->delete("/produtos/{$this->cimento->id}")->assertNotFound();

        $this->assertDatabaseHas('produtos', ['id' => $this->cimento->id]);
    }

    public function test_quem_entra_com_a_chave_nao_ve_a_lixeira(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->actingAs($outro)
            ->withSession(['acessos' => [$this->usuario->id => $this->usuario->chave_acesso]])
            ->get("/empresas/{$this->usuario->id}/produtos")
            ->assertOk()
            ->assertSee('Cimento')
            ->assertDontSee('data-excluir-url', false)
            ->assertDontSee('id="modal-excluir"', false);
    }

    public function test_id_inexistente_ou_que_nao_e_numero_da_404(): void
    {
        $this->actingAs($this->usuario)->delete('/produtos/999999')->assertNotFound();
        $this->actingAs($this->usuario)->delete('/produtos/abc')->assertNotFound();
    }

    public function test_visitante_nao_consegue_excluir(): void
    {
        $this->delete("/produtos/{$this->cimento->id}")->assertRedirect('/login');

        $this->assertDatabaseHas('produtos', ['id' => $this->cimento->id]);
    }
}
