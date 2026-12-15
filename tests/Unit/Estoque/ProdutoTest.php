<?php 
namespace Tests\Unit\Estoque;

use App\Estoque\Dominio\Produto;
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
}