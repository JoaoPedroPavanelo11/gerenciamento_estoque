<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EdicaoProdutoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    private Produto $cimento;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->cimento = $this->usuario->produtos()->create(['nome' => 'Cimento', 'preco' => 39, 'quantidade' => 0]);
    }

    public function test_card_mostra_botao_editar_para_o_dono(): void
    {
        $this->actingAs($this->usuario)->get('/produtos')
            ->assertOk()
            ->assertSee("/produtos/{$this->cimento->id}/edit", false);
    }

    public function test_tela_de_edicao_abre_preenchida_com_os_dados_atuais(): void
    {
        $this->actingAs($this->usuario)->get("/produtos/{$this->cimento->id}/edit")
            ->assertOk()
            ->assertSee('Editar produto')
            ->assertSee('value="Cimento"', false)
            ->assertSee('value="39,00"', false)
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_salvar_volta_para_a_lista_com_mensagem_do_produto(): void
    {
        $this->actingAs($this->usuario)
            ->put("/produtos/{$this->cimento->id}", ['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento CP-II', 'preco' => '42,50', 'quantidade' => 15])
            ->assertRedirect('/produtos')
            ->assertSessionHas('msg', '"Cimento CP-II" foi alterado com sucesso!');

        $this->assertDatabaseHas('produtos', [
            'id' => $this->cimento->id,
            'nome' => 'Cimento CP-II',
            'preco' => 42.50,
        ]);
    }

    public function test_edicao_nao_muda_a_quantidade(): void
    {
        // Mesmo que alguém mande a quantidade na mão, o estoque so muda pela movimentação
        $this->actingAs($this->usuario)
            ->put("/produtos/{$this->cimento->id}", ['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento', 'preco' => '39', 'quantidade' => 500]);

        $this->assertSame(0, $this->cimento->fresh()->quantidade);
        $this->assertSame(0, $this->cimento->movimentacoes()->count());
    }

    public function test_dados_invalidos_nao_alteram_o_produto(): void
    {
        $this->actingAs($this->usuario)
            ->from("/produtos/{$this->cimento->id}/edit")
            ->put("/produtos/{$this->cimento->id}", ['nome' => '', 'preco' => '-1'])
            ->assertRedirect("/produtos/{$this->cimento->id}/edit")
            ->assertSessionHasErrors(['nome', 'preco']);

        // O produto continua exatamente como estava
        $this->assertDatabaseHas('produtos', ['id' => $this->cimento->id, 'nome' => 'Cimento', 'preco' => 39, 'quantidade' => 0]);
    }

    public function test_nao_abre_edicao_de_produto_de_outro_usuario(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->actingAs($outro)->get("/produtos/{$this->cimento->id}/edit")->assertNotFound();
    }

    public function test_id_que_nao_e_numero_da_404(): void
    {
        $this->actingAs($this->usuario)->get('/produtos/abc/edit')->assertNotFound();
    }

    public function test_visitante_nao_acessa_a_edicao(): void
    {
        $this->get("/produtos/{$this->cimento->id}/edit")->assertRedirect('/login');
    }

    public function test_produto_antigo_sem_categoria_precisa_escolher_uma_para_salvar(): void
    {
        $this->actingAs($this->usuario)
            ->put("/produtos/{$this->cimento->id}", ['nome' => 'Cimento', 'preco' => '39'])
            ->assertSessionHasErrors(['categoria_id' => 'Escolha a categoria do produto.']);

        $this->assertNull($this->cimento->fresh()->categoria_id);
    }

    public function test_tela_de_edicao_ja_vem_com_a_categoria_do_produto_marcada(): void
    {
        $this->cimento->update(['categoria_id' => $this->categoriaId('material')]);

        $this->actingAs($this->usuario)->get("/produtos/{$this->cimento->id}/edit")
            ->assertSee('value="'.$this->categoriaId('material').'" selected', false);
    }
}
