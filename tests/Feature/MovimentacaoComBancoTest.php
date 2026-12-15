<?php

namespace Tests\Feature;

use App\Estoque\Aplicacao\AjustarEstoque;
use App\Estoque\Aplicacao\CadastrarProduto;
use App\Estoque\Aplicacao\RegistrarEntrada;
use App\Estoque\Aplicacao\RegistrarSaida;
use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\ProdutoNaoEncontrado;
use App\Estoque\Dominio\SaldoInsuficiente;
use App\Models\Categoria;
use App\Models\HistoricoProduto;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovimentacaoComBancoTest extends TestCase
{
    use RefreshDatabase;

    private Produto $produto;

    protected function setUp(): void
    {
        parent::setUp();

        $usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->produto = $usuario->produtos()->create(['nome' => 'Cimento', 'preco' => 40, 'quantidade' => 0]);
    }

    public function test_entrada_grava_saldo_custo_e_movimentacao(): void
    {
        $this->entrada(10, 20.0);
        $this->entrada(10, 30.0);

        $produto = $this->produto->fresh();
        $this->assertSame(20, $produto->quantidade);
        $this->assertEquals(25.0, (float) $produto->custo_medio);

        $ultima = Movimentacao::latest('id')->first();
        $this->assertSame(Movimentacao::ENTRADA, $ultima->tipo);
        $this->assertSame('compra', $ultima->motivo);
        $this->assertSame(10, $ultima->saldo_anterior);
        $this->assertSame(20, $ultima->saldo_posterior);
        $this->assertSame($this->produto->usuario_id, $ultima->usuario_id);
        $this->assertSame('Cimento', $ultima->produto_nome);
    }

    public function test_movimentacao_nao_entra_no_historico_do_produto(): void
    {
        $antes = HistoricoProduto::count();

        $this->entrada(10, 20.0);

        $this->assertSame($antes, HistoricoProduto::count());
    }

    public function test_saida_grava_custo_e_lucro(): void
    {
        $this->entrada(10, 20.0);

        app(RegistrarSaida::class)->executar($this->produto->id, 3, Motivo::Venda, 35.0);

        $this->assertSame(7, $this->produto->fresh()->quantidade);
        $this->assertEquals(45.0, Movimentacao::latest('id')->first()->lucro());
    }

    public function test_saida_sem_saldo_nao_grava_nada(): void
    {
        $this->entrada(2, 20.0);

        try {
            app(RegistrarSaida::class)->executar($this->produto->id, 5, Motivo::Venda);
            $this->fail('A saída deveria ter sido barrada.');
        } catch (SaldoInsuficiente) {
        }

        $this->assertSame(2, $this->produto->fresh()->quantidade);
        $this->assertSame(1, Movimentacao::count());
    }

    public function test_saida_que_zera_tira_a_pendencia_de_custo(): void
    {
        $this->entrada(4, 0.0);
        $this->produto->forceFill(['custo_pendente' => true])->saveQuietly();

        app(RegistrarSaida::class)->executar($this->produto->id, 4, Motivo::Perda);

        $this->assertFalse($this->produto->fresh()->custo_pendente);
    }

    public function test_ajuste_para_cima_para_baixo_e_igual(): void
    {
        $this->entrada(10, 20.0);
        $ajustar = app(AjustarEstoque::class);

        $this->assertSame(2, $ajustar->executar($this->produto->id, 12)->quantidade);
        $this->assertSame(3, $ajustar->executar($this->produto->id, 9)->quantidade);
        $this->assertNull($ajustar->executar($this->produto->id, 9));

        $this->assertSame(9, $this->produto->fresh()->quantidade);
        $this->assertSame(3, Movimentacao::count());
    }

    public function test_cadastro_registra_o_estoque_inicial_sem_somar_de_novo(): void
    {
        $areia = app(CadastrarProduto::class)->executar($this->produto->usuario_id, 'Areia', 10, Categoria::first()->id, null, 8, 6.5);

        $registro = Movimentacao::sole();
        $this->assertSame(8, Produto::find($areia->id())->quantidade);
        $this->assertSame('estoque_inicial', $registro->motivo);
        $this->assertSame(0, $registro->saldo_anterior);
        $this->assertSame(8, $registro->saldo_posterior);
        $this->assertEquals(6.5, (float) $registro->custo_unitario);
    }

    public function test_produto_sem_dono_nao_movimenta(): void
    {
        $semDono = Produto::create(['nome' => 'Seeder', 'preco' => 1, 'quantidade' => 5]);

        $this->expectException(ProdutoNaoEncontrado::class);

        app(RegistrarEntrada::class)->executar($semDono->id, 1, Motivo::Compra);
    }

    private function entrada(int $quantidade, float $custo): void
    {
        app(RegistrarEntrada::class)->executar($this->produto->id, $quantidade, Motivo::Compra, $custo);
    }
}
