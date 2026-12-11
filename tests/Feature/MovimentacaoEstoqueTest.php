<?php

namespace Tests\Feature;

use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\Usuario;
use App\Services\MovimentacaoEstoque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MovimentacaoEstoqueTest extends TestCase
{
    use RefreshDatabase;

    private MovimentacaoEstoque $estoque;
    private Produto $produto;

    protected function setUp(): void
    {
        parent::setUp();

        $usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->produto = $usuario->produtos()->create(['nome' => 'Cimento', 'preco' => 40, 'quantidade' => 0]);
        $this->estoque = new MovimentacaoEstoque();
    }

    public function test_entrada_soma_ao_saldo_e_registra(): void
    {
        $mov = $this->estoque->entrada($this->produto, 10, 'compra', 20.0);

        $this->assertSame(10, $this->produto->fresh()->quantidade);
        $this->assertSame(Movimentacao::ENTRADA, $mov->tipo);
        $this->assertSame(0, $mov->saldo_anterior);
        $this->assertSame(10, $mov->saldo_posterior);
    }

    public function test_custo_medio_ponderado(): void
    {
        // 10 un. a R$ 20 + 10 un. a R$ 30 = 20 un. valendo R$ 500 -> média R$ 25
        $this->estoque->entrada($this->produto, 10, 'compra', 20.0);
        $this->estoque->entrada($this->produto, 10, 'compra', 30.0);

        $this->assertEquals(25.0, (float) $this->produto->fresh()->custo_medio);
    }

    public function test_entrada_sem_custo_mantem_o_custo_medio(): void
    {
        $this->estoque->entrada($this->produto, 10, 'compra', 20.0);
        $this->estoque->entrada($this->produto, 5, 'devolucao_cliente');

        $this->assertEquals(20.0, (float) $this->produto->fresh()->custo_medio);
    }

    public function test_saida_guarda_custo_e_calcula_lucro(): void
    {
        $this->estoque->entrada($this->produto, 10, 'compra', 20.0);

        $mov = $this->estoque->saida($this->produto, 3, 'venda', 35.0);

        $this->assertSame(7, $this->produto->fresh()->quantidade);
        $this->assertEquals(45.0, $mov->lucro()); // (35 - 20) x 3
    }

    public function test_saida_maior_que_o_saldo_e_barrada(): void
    {
        $this->estoque->entrada($this->produto, 2, 'compra', 20.0);

        $this->expectException(ValidationException::class);

        try {
            $this->estoque->saida($this->produto, 5, 'venda');
        } finally {
            $this->assertSame(2, $this->produto->fresh()->quantidade);
            $this->assertSame(1, Movimentacao::count());
        }
    }

    public function test_quantidade_zero_e_barrada(): void
    {
        $this->expectException(ValidationException::class);

        $this->estoque->entrada($this->produto, 0, 'compra');
    }

    public function test_ajuste_para_cima_para_baixo_e_igual(): void
    {
        $this->estoque->entrada($this->produto, 10, 'compra', 20.0);

        $subiu = $this->estoque->ajustarPara($this->produto, 12);
        $this->assertSame(Movimentacao::ENTRADA, $subiu->tipo);
        $this->assertSame(2, $subiu->quantidade);

        $desceu = $this->estoque->ajustarPara($this->produto, 9);
        $this->assertSame(Movimentacao::SAIDA, $desceu->tipo);
        $this->assertSame(3, $desceu->quantidade);

        $this->assertNull($this->estoque->ajustarPara($this->produto, 9));
        $this->assertSame(9, $this->produto->fresh()->quantidade);
    }

    public function test_estoque_inicial_registra_sem_somar_de_novo(): void
    {
        $produto = $this->produto->usuario->produtos()->create(['nome' => 'Areia', 'preco' => 10, 'quantidade' => 8]);

        $mov = $this->estoque->estoqueInicial($produto);

        $this->assertSame(8, $produto->fresh()->quantidade);
        $this->assertSame('estoque_inicial', $mov->motivo);
        $this->assertSame(0, $mov->saldo_anterior);
        $this->assertSame(8, $mov->saldo_posterior);
    }
}
