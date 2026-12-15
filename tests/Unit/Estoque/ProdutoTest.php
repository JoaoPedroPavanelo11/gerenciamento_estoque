<?php

namespace Tests\Unit\Estoque;

use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\SaldoInsuficiente;
use App\Estoque\Dominio\TipoMovimentacao;
use PHPUnit\Framework\TestCase;

class ProdutoTest extends TestCase
{
    public function test_entrada_recalcula_o_custo_medio(): void
    {
        // 10 quantidades e 5 reais a unidade
        $produto = $this->produto(10, 5);
        $produto->entrada(10, Motivo::Compra, 15);

        $this->assertSame(20, $produto->quantidade());
        $this->assertSame(10.0, $produto->custoMedio());
    }

    public function test_entrada_com_quantidade_zero_lanca_excecao(): void
    {
        $produto = $this->produto(10, 5);

        $this->expectException(\InvalidArgumentException::class);

        $produto->entrada(0, Motivo::Compra, 15);
    }

    public function test_entrada_sem_custo_mantem_o_custo_medio(): void
    {
        $produto = $this->produto(10, 20);

        $movimentacao = $produto->entrada(5, Motivo::DevolucaoCliente);

        $this->assertSame(20.0, $produto->custoMedio());
        $this->assertSame(20.0, $movimentacao->custoUnitario);
    }

    public function test_entrada_gera_a_movimentacao_com_os_saldos(): void
    {
        $produto = $this->produto(0, 0);

        $movimentacao = $produto->entrada(10, Motivo::Compra, 20, 'Nota 123');

        $this->assertSame(TipoMovimentacao::Entrada, $movimentacao->tipo);
        $this->assertSame(Motivo::Compra, $movimentacao->motivo);
        $this->assertSame(10, $movimentacao->quantidade);
        $this->assertSame(0, $movimentacao->saldoAnterior);
        $this->assertSame(10, $movimentacao->saldoPosterior);
        $this->assertSame('Nota 123', $movimentacao->observacao);
    }

    public function test_saida_baixa_o_saldo_sem_mudar_o_custo_medio(): void
    {
        $produto = $this->produto(20, 10);

        $produto->saida(5, Motivo::Venda);

        $this->assertSame(15, $produto->quantidade());
        $this->assertSame(10.0, $produto->custoMedio());
    }

    public function test_saida_registra_o_custo_medio_e_o_valor_de_venda(): void
    {
        $produto = $this->produto(10, 20);

        $movimentacao = $produto->saida(3, Motivo::Venda, 35);

        $this->assertSame(TipoMovimentacao::Saida, $movimentacao->tipo);
        $this->assertSame(20.0, $movimentacao->custoUnitario);
        $this->assertSame(45.0, $movimentacao->lucro());
    }

    public function test_saida_maior_que_o_saldo_lanca_saldo_insuficiente(): void
    {
        $produto = $this->produto(10, 5);

        $this->expectException(SaldoInsuficiente::class);
        $this->expectExceptionMessage('há apenas 10 unidades');

        $produto->saida(11, Motivo::Venda);
    }

    public function test_saida_com_quantidade_zero_lanca_excecao(): void
    {
        $produto = $this->produto(10, 5);

        $this->expectException(\InvalidArgumentException::class);

        $produto->saida(0, Motivo::Venda);
    }

    public function test_saida_que_zera_o_saldo_limpa_o_custo_pendente(): void
    {
        $produto = $this->produto(10, 5, custoPendente: true);

        $produto->saida(10, Motivo::Venda);

        $this->assertSame(0, $produto->quantidade());
        $this->assertFalse($produto->custoPendente());
    }

    public function test_saida_parcial_mantem_o_custo_pendente(): void
    {
        $produto = $this->produto(10, 5, custoPendente: true);

        $produto->saida(4, Motivo::Venda);

        $this->assertTrue($produto->custoPendente());
    }

    public function test_ajuste_para_cima_vira_entrada_pelo_custo_medio(): void
    {
        $produto = $this->produto(10, 20);

        $movimentacao = $produto->ajustarPara(12);

        $this->assertSame(TipoMovimentacao::Entrada, $movimentacao->tipo);
        $this->assertSame(Motivo::Ajuste, $movimentacao->motivo);
        $this->assertSame(2, $movimentacao->quantidade);
        $this->assertSame(20.0, $produto->custoMedio());
    }

    public function test_ajuste_para_baixo_vira_saida(): void
    {
        $produto = $this->produto(10, 20);

        $movimentacao = $produto->ajustarPara(7);

        $this->assertSame(TipoMovimentacao::Saida, $movimentacao->tipo);
        $this->assertSame(3, $movimentacao->quantidade);
        $this->assertSame(7, $produto->quantidade());
    }

    public function test_ajuste_igual_ao_saldo_nao_gera_movimentacao(): void
    {
        $produto = $this->produto(10, 20);

        $this->assertNull($produto->ajustarPara(10));
    }

    public function test_estoque_inicial_registra_sem_somar_de_novo(): void
    {
        $produto = $this->produto(8, 12);

        $movimentacao = $produto->estoqueInicial();

        $this->assertSame(8, $produto->quantidade());
        $this->assertSame(Motivo::EstoqueInicial, $movimentacao->motivo);
        $this->assertSame(0, $movimentacao->saldoAnterior);
        $this->assertSame(8, $movimentacao->saldoPosterior);
        $this->assertSame(12.0, $movimentacao->custoUnitario);
    }

    private function produto(int $quantidade, float $custoMedio, bool $custoPendente = false): Produto
    {
        return new Produto(1, 1, 'Cimento', $quantidade, $custoMedio, $custoPendente);
    }
}
