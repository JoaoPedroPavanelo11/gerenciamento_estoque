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

    public function test_sem_filtro_mostra_produtos_acima_de_5000(): void
    {
        $this->criarProduto('Notebook', preco: 6000, quantidade: 5);

        $this->actingAs($this->usuario)->get('/produtos')
            ->assertOk()
            ->assertSee('Notebook')
            ->assertSee('Banana');
    }

    public function test_slider_no_final_nao_esconde_produtos_caros(): void
    {
        $this->criarProduto('Notebook', preco: 6012.90, quantidade: 5);

        // O slider vai ate o mais caro (arredondado para 6050). No final dele = sem limite
        $this->actingAs($this->usuario)->get('/produtos?busca=note&preco_max=6050&ordem=recentes')
            ->assertOk()
            ->assertSee('max="6050"', false)
            ->assertSee('Sem limite')
            ->assertSee('Notebook');
    }

    public function test_filtro_preco_max_mostra_ate_o_valor_do_menor_para_o_maior(): void
    {
        $this->criarProduto('Notebook', preco: 6000, quantidade: 5);

        // O formulario manda ordem=recentes por padrao; filtrando preço vira menor preço
        $this->actingAs($this->usuario)->get('/produtos?preco_max=20&ordem=recentes')
            ->assertOk()
            ->assertSeeInOrder(['Banana', 'Feijao', 'Cafe'])
            ->assertDontSee('Arroz')
            ->assertDontSee('Notebook');
    }

    public function test_preco_max_invalido_e_ignorado(): void
    {
        $this->actingAs($this->usuario)->get('/produtos?preco_max=abc')
            ->assertOk()
            ->assertSee('Arroz')
            ->assertSee('Banana');
    }

    public function test_situacao_do_produto_pela_quantidade(): void
    {
        $this->assertSame('esgotado', (new Produto(['quantidade' => 0]))->situacao());
        $this->assertSame('baixo', (new Produto(['quantidade' => 1]))->situacao());
        $this->assertSame('baixo', (new Produto(['quantidade' => 9]))->situacao());
        $this->assertSame('em_estoque', (new Produto(['quantidade' => 10]))->situacao());
    }
}
