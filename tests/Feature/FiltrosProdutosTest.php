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

    // O dashboard da mesma tela mostra produtos com estoque baixo, então a lista é conferida pelos dados da view
    private function nomesNaLista(string $url): array
    {
        return $this->actingAs($this->usuario)->get($url)
            ->assertOk()
            ->viewData('produtos')
            ->pluck('nome')
            ->all();
    }

    public function test_busca_ignora_maiusculas_e_minusculas(): void
    {
        foreach (['arroz', 'ARROZ', 'aRrOz'] as $termo) {
            $this->assertSame(['Arroz'], $this->nomesNaLista('/produtos?busca='.$termo));
        }
    }

    public function test_filtro_estoque_baixo_traz_so_de_1_a_9(): void
    {
        $this->assertEqualsCanonicalizing(['Feijao', 'Cafe'], $this->nomesNaLista('/produtos?situacao[]=baixo'));
    }

    public function test_ordenar_por_menor_preco(): void
    {
        $this->assertSame(['Banana', 'Feijao', 'Cafe', 'Arroz'], $this->nomesNaLista('/produtos?ordem=menor_preco'));
    }

    public function test_ordenar_por_nome(): void
    {
        $this->assertSame(['Arroz', 'Banana', 'Cafe', 'Feijao'], $this->nomesNaLista('/produtos?ordem=nome'));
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
        $this->assertSame(['Banana', 'Feijao', 'Cafe'], $this->nomesNaLista('/produtos?preco_max=20&ordem=recentes'));
    }

    public function test_situacao_enviada_como_texto_funciona_como_lista(): void
    {
        $this->assertEqualsCanonicalizing(['Feijao', 'Cafe'], $this->nomesNaLista('/produtos?situacao=baixo'));
    }

    public function test_situacao_desconhecida_e_ignorada(): void
    {
        $this->assertCount(4, $this->nomesNaLista('/produtos?situacao[]=qualquer'));
        $this->assertCount(4, $this->nomesNaLista('/produtos?situacao[0][]=baixo'));
    }

    public function test_busca_enviada_como_lista_e_ignorada(): void
    {
        $this->assertCount(4, $this->nomesNaLista('/produtos?busca[]=arroz'));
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

    private function categorizar(string $nome, string $slug): void
    {
        Produto::where('nome', $nome)->update(['categoria_id' => $this->categoriaId($slug)]);
    }

    public function test_filtro_por_uma_categoria(): void
    {
        $this->categorizar('Arroz', 'alimentos-e-bebidas');
        $this->categorizar('Cafe', 'alimentos-e-bebidas');
        $this->categorizar('Banana', 'outros');

        $this->assertSame(['Arroz', 'Cafe'], $this->nomesNaLista('/produtos?categoria[]=alimentos-e-bebidas&ordem=nome'));
    }

    public function test_filtro_por_varias_categorias_e_sem_categoria(): void
    {
        $this->categorizar('Arroz', 'alimentos-e-bebidas');
        $this->categorizar('Banana', 'outros');
        $this->categorizar('Cafe', 'limpeza');

        $this->assertSame(['Arroz', 'Feijao'], $this->nomesNaLista('/produtos?categoria[]=alimentos-e-bebidas&categoria[]=sem-categoria&ordem=nome'));
    }

    public function test_categoria_combina_com_a_situacao(): void
    {
        $this->categorizar('Arroz', 'alimentos-e-bebidas');
        $this->categorizar('Cafe', 'alimentos-e-bebidas');

        $this->assertSame(['Cafe'], $this->nomesNaLista('/produtos?categoria=alimentos-e-bebidas&situacao=baixo'));
    }

    public function test_categoria_desconhecida_ou_em_formato_estranho_e_ignorada(): void
    {
        $this->assertCount(4, $this->nomesNaLista('/produtos?categoria[]=nao-existe'));
        $this->assertCount(4, $this->nomesNaLista('/produtos?categoria[x][]=outros'));
    }

    public function test_card_mostra_a_categoria_do_produto(): void
    {
        $this->categorizar('Arroz', 'alimentos-e-bebidas');

        $this->actingAs($this->usuario)->get('/produtos?busca=arroz')
            ->assertSee('data-categoria-card>Alimentos e bebidas</p>', false);
    }
}
