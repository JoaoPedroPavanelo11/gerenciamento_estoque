<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiltrosProdutosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);

        $this->criarProduto('Arroz', preco: 30, quantidade: 0);
        $this->criarProduto('Feijao', preco: 10, quantidade: 1);
        $this->criarProduto('Cafe', preco: 20, quantidade: 9);
        $this->criarProduto('Banana', preco: 5, quantidade: 10);
    }

    private function criarProduto(string $nome, float $preco, int $quantidade): Produto
    {
        $produto = new Produto(['nome' => $nome, 'preco' => $preco, 'quantidade' => $quantidade]);
        $this->usuario->produtos()->save($produto);

        return $produto;
    }

    public function test_busca_ignora_maiusculas_e_minusculas(): void
    {
        foreach (['arroz', 'ARROZ', 'aRrOz'] as $termo) {
            $this->actingAs($this->usuario)->get('/produtos?busca=' . $termo)
                ->assertOk()
                ->assertSee('Arroz')
                ->assertDontSee('Feijao');
        }
    }

    public function test_filtro_estoque_baixo_traz_so_de_1_a_9(): void
    {
        $this->actingAs($this->usuario)->get('/produtos?situacao[]=baixo')
            ->assertOk()
            ->assertSee('Feijao')
            ->assertSee('Cafe')
            ->assertDontSee('Arroz')
            ->assertDontSee('Banana');
    }

    public function test_ordenar_por_menor_preco(): void
    {
        $this->actingAs($this->usuario)->get('/produtos?ordem=menor_preco')
            ->assertSeeInOrder(['Banana', 'Feijao', 'Cafe', 'Arroz']);
    }

    public function test_ordenar_por_nome(): void
    {
        $this->actingAs($this->usuario)->get('/produtos?ordem=nome')
            ->assertSeeInOrder(['Arroz', 'Banana', 'Cafe', 'Feijao']);
    }

    public function test_situacao_do_produto_pela_quantidade(): void
    {
        $this->assertSame('esgotado', (new Produto(['quantidade' => 0]))->situacao());
        $this->assertSame('baixo', (new Produto(['quantidade' => 1]))->situacao());
        $this->assertSame('baixo', (new Produto(['quantidade' => 9]))->situacao());
        $this->assertSame('em_estoque', (new Produto(['quantidade' => 10]))->situacao());
    }
}
