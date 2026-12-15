<?php 
namespace Tests\Unit\Estoque;

use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\SaldoInsuficiente;
use PHPUnit\Framework\TestCase;

class ProdutoTest extends TestCase
{
    public function test_entrada_recalcula_o_custo_medio():void
    {
        // 10 quantidades e 5 reais a unidade
        $produto = new Produto(10,5);
        $produto->entrada(10,15);

        $this->assertSame(20, $produto->quantidade());
        $this->assertSame(10.0, $produto->custoMedio());
    }

    public function test_entrada_com_quantidade_zero_lanca_excecao(): void
    {
        $produto = new Produto(10, 5);

        $this->expectException(\InvalidArgumentException::class);

        $produto->entrada(0, 15);
    }

    public function test_saida_baixa_o_saldo_sem_mudar_o_custo_medio(): void
    {
        $produto = new Produto(20, 10);

        $produto->saida(5);

        $this->assertSame(15, $produto->quantidade());
        $this->assertSame(10.0, $produto->custoMedio());
    }

    public function test_saida_maior_que_o_saldo_lanca_saldo_insuficiente(): void
    {
        $produto = new Produto(10, 5);

        $this->expectException(SaldoInsuficiente::class);
        $this->expectExceptionMessage('há apenas 10 unidades');

        $produto->saida(11);
    }

    public function test_saida_com_quantidade_zero_lanca_excecao(): void
    {
        $produto = new Produto(10, 5);

        $this->expectException(\InvalidArgumentException::class);

        $produto->saida(0);
    }

    public function test_saida_que_zera_o_saldo_limpa_o_custo_pendente(): void
    {
        $produto = new Produto(10, 5, custoPendente: true);

        $produto->saida(10);

        $this->assertSame(0, $produto->quantidade());
        $this->assertFalse($produto->custoPendente());
    }

    public function test_saida_parcial_mantem_o_custo_pendente(): void
    {
        $produto = new Produto(10, 5, custoPendente: true);

        $produto->saida(4);

        $this->assertTrue($produto->custoPendente());
    }
}