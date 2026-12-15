<?php

namespace Tests\Unit\Estoque;

use App\Estoque\Aplicacao\AjustarEstoque;
use App\Estoque\Aplicacao\RegistrarEntrada;
use App\Estoque\Aplicacao\RegistrarEstoqueInicial;
use App\Estoque\Aplicacao\RegistrarSaida;
use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\ProdutoNaoEncontrado;
use App\Estoque\Dominio\SaldoInsuficiente;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Estoque\EmMemoria\MovimentacaoRepositorioEmMemoria;
use Tests\Unit\Estoque\EmMemoria\ProdutoRepositorioEmMemoria;
use Tests\Unit\Estoque\EmMemoria\TransacaoImediata;

class CasosDeUsoTest extends TestCase
{
    private ProdutoRepositorioEmMemoria $produtos;

    private MovimentacaoRepositorioEmMemoria $movimentacoes;

    protected function setUp(): void
    {
        $this->produtos = new ProdutoRepositorioEmMemoria(new Produto(1, 7, 'Cimento', 10, 20.0));
        $this->movimentacoes = new MovimentacaoRepositorioEmMemoria;
    }

    public function test_entrada_salva_o_produto_e_registra_a_movimentacao(): void
    {
        $movimentacao = $this->caso(RegistrarEntrada::class)->executar(1, 10, Motivo::Compra, 30.0);

        $this->assertSame(20, $this->produtos->buscar(1)->quantidade());
        $this->assertSame(25.0, $this->produtos->buscar(1)->custoMedio());
        $this->assertSame([$movimentacao], $this->movimentacoes->registradas);
        $this->assertSame(7, $movimentacao->usuarioId);
    }

    public function test_saida_sem_saldo_nao_salva_nem_registra(): void
    {
        try {
            $this->caso(RegistrarSaida::class)->executar(1, 11, Motivo::Venda);
            $this->fail('A saída deveria ter sido barrada.');
        } catch (SaldoInsuficiente) {
        }

        $this->assertSame(10, $this->produtos->buscar(1)->quantidade());
        $this->assertSame([], $this->movimentacoes->registradas);
    }

    public function test_ajuste_sem_diferenca_nao_registra_nada(): void
    {
        $resultado = $this->caso(AjustarEstoque::class)->executar(1, 10);

        $this->assertNull($resultado);
        $this->assertSame([], $this->movimentacoes->registradas);
    }

    public function test_ajuste_registra_a_diferenca(): void
    {
        $movimentacao = $this->caso(AjustarEstoque::class)->executar(1, 4);

        $this->assertSame(6, $movimentacao->quantidade);
        $this->assertSame(4, $this->produtos->buscar(1)->quantidade());
    }

    public function test_estoque_inicial_so_registra_a_movimentacao(): void
    {
        $movimentacao = $this->caso(RegistrarEstoqueInicial::class)->executar(1);

        $this->assertSame(10, $this->produtos->buscar(1)->quantidade());
        $this->assertSame(Motivo::EstoqueInicial, $movimentacao->motivo);
        $this->assertCount(1, $this->movimentacoes->registradas);
    }

    public function test_produto_inexistente(): void
    {
        $this->expectException(ProdutoNaoEncontrado::class);

        $this->caso(RegistrarEntrada::class)->executar(99, 1, Motivo::Compra);
    }

    /**
     * @template T
     *
     * @param  class-string<T>  $classe
     * @return T
     */
    private function caso(string $classe): object
    {
        return new $classe($this->produtos, $this->movimentacoes, new TransacaoImediata);
    }
}
