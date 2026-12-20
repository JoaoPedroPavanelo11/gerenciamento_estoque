<?php

namespace Tests\Feature;

use App\Models\HistoricoProduto;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LixeiraTest extends TestCase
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

    public function test_produto_excluido_aparece_na_lixeira(): void
    {
        $this->cimento->delete();

        $this->actingAs($this->usuario)->get('/produtos/lixeira')
            ->assertOk()
            ->assertSee('Cimento')
            ->assertSee('some em 30 dias');
    }

    public function test_restaurar_devolve_o_produto_para_o_estoque(): void
    {
        $this->cimento->delete();

        $this->actingAs($this->usuario)
            ->put("/produtos/lixeira/{$this->cimento->id}/restaurar")
            ->assertRedirect('/produtos/lixeira')
            ->assertSessionHas('msg', '"Cimento" voltou para o estoque.');

        $this->assertNotSoftDeleted($this->cimento);
        $this->get('/produtos')->assertSee('Cimento');
    }

    public function test_apagar_de_vez_remove_do_banco(): void
    {
        $this->cimento->delete();

        $this->actingAs($this->usuario)->delete("/produtos/lixeira/{$this->cimento->id}")->assertRedirect('/produtos/lixeira');

        $this->assertModelMissing($this->cimento);
    }

    public function test_so_apaga_de_vez_o_que_esta_na_lixeira(): void
    {
        $this->actingAs($this->usuario)->delete("/produtos/lixeira/{$this->cimento->id}")->assertNotFound();

        $this->assertNotSoftDeleted($this->cimento);
    }

    public function test_nao_mexe_na_lixeira_de_outro_usuario(): void
    {
        $this->cimento->delete();
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->actingAs($outro)->get('/produtos/lixeira')->assertDontSee('Cimento');
        $this->put("/produtos/lixeira/{$this->cimento->id}/restaurar")->assertNotFound();
        $this->delete("/produtos/lixeira/{$this->cimento->id}")->assertNotFound();

        $this->assertSoftDeleted($this->cimento);
    }

    public function test_historico_registra_lixeira_restauracao_e_exclusao_definitiva(): void
    {
        $this->cimento->delete();
        $this->cimento->restore();
        $this->cimento->delete();
        $this->cimento->forceDelete();

        $acoes = HistoricoProduto::where('produto_id', $this->cimento->id)->orderBy('id')->pluck('acao')->all();

        $this->assertSame(['cadastrado', 'excluido', 'restaurado', 'excluido', 'excluido_definitivo'], $acoes);

        $this->actingAs($this->usuario)->get('/produtos/historico')
            ->assertSee('Restaurado')
            ->assertSee('Excluído de vez');
    }

    public function test_prune_apaga_so_o_que_passou_de_30_dias(): void
    {
        $areia = $this->usuario->produtos()->create(['nome' => 'Areia', 'preco' => 10, 'quantidade' => 3]);

        $this->travel(-31)->days();
        $this->cimento->delete();
        $this->travelBack();

        $areia->delete();

        $this->artisan('model:prune', ['--model' => Produto::class])->assertSuccessful();

        $this->assertModelMissing($this->cimento);
        $this->assertSoftDeleted($areia);
    }
}
