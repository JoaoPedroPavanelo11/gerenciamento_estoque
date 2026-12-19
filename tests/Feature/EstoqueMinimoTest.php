<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstoqueMinimoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function produto(string $nome, int $quantidade, int $estoqueMinimo): Produto
    {
        $produto = $this->usuario->produtos()->create(['nome' => $nome, 'preco' => 10, 'quantidade' => $quantidade]);
        $produto->estoque_minimo = $estoqueMinimo;
        $produto->save();

        return $produto;
    }

    public function test_cadastro_salva_o_estoque_minimo_escolhido(): void
    {
        $this->actingAs($this->usuario)->post('/produtos', [
            'categoria_id' => $this->categoriaId(),
            'nome' => 'Parafuso',
            'preco' => '0,50',
            'quantidade' => 300,
            'custo_unitario' => '0,20',
            'estoque_minimo' => 100,
        ])->assertRedirect('/produtos');

        $this->assertSame(100, Produto::where('nome', 'Parafuso')->value('estoque_minimo'));
    }

    public function test_formulario_de_cadastro_sugere_o_minimo_padrao(): void
    {
        $this->actingAs($this->usuario)->get('/produtos/create')
            ->assertSee('name="estoque_minimo"', false)
            ->assertSee('value="10"', false);
    }

    public function test_edicao_troca_o_estoque_minimo(): void
    {
        $betoneira = $this->produto('Betoneira', 2, 10);

        $this->actingAs($this->usuario)->put("/produtos/{$betoneira->id}", [
            'categoria_id' => $this->categoriaId(),
            'nome' => 'Betoneira',
            'preco' => '2.500,00',
            'estoque_minimo' => 1,
        ])->assertRedirect('/produtos');

        $this->assertSame(1, $betoneira->refresh()->estoque_minimo);
    }

    public function test_estoque_minimo_negativo_volta_com_erro(): void
    {
        $this->actingAs($this->usuario)->post('/produtos', [
            'categoria_id' => $this->categoriaId(),
            'nome' => 'Areia',
            'preco' => '10',
            'quantidade' => 5,
            'custo_unitario' => '6',
            'estoque_minimo' => -3,
        ])->assertSessionHasErrors('estoque_minimo');

        $this->assertDatabaseMissing('produtos', ['nome' => 'Areia']);
    }

    public function test_situacao_usa_o_minimo_de_cada_produto(): void
    {
        $this->assertSame('baixo', $this->produto('Parafuso', 80, 100)->situacao());
        $this->assertSame('em_estoque', $this->produto('Betoneira', 2, 1)->situacao());
        $this->assertSame('em_estoque', $this->produto('Lixa', 1, 0)->situacao());
        $this->assertSame('esgotado', $this->produto('Prego', 0, 0)->situacao());
    }

    public function test_filtros_e_dashboard_usam_o_minimo_de_cada_produto(): void
    {
        $this->produto('Parafuso', 80, 100);
        $this->produto('Betoneira', 2, 1);
        $this->produto('Prego', 0, 0);

        $resposta = $this->actingAs($this->usuario)->get('/produtos?situacao[]=baixo');

        $resposta->assertViewHas('produtos', fn ($produtos) => $produtos->pluck('nome')->all() === ['Parafuso']);
        $resposta->assertViewHas('resumo', fn ($resumo) => $resumo->porSituacao === ['em_estoque' => 1, 'baixo' => 1, 'esgotado' => 1]
            && $resumo->acabando->pluck('nome')->all() === ['Parafuso']);

        $this->get('/produtos?situacao[]=em_estoque')
            ->assertViewHas('produtos', fn ($produtos) => $produtos->pluck('nome')->all() === ['Betoneira']);
    }
}
