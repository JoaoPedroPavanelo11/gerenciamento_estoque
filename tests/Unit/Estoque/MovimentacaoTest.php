<?php

namespace Tests\Unit\Estoque;

use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\Movimentacao;
use App\Estoque\Dominio\TipoMovimentacao;
use PHPUnit\Framework\TestCase;

class MovimentacaoTest extends TestCase
{
    public function test_lucro_da_venda_usa_o_custo_da_saida(): void
    {
        $venda = $this->saida(quantidade: 3, custoUnitario: 20.0, valorUnitario: 35.0);

        $this->assertSame(45.0, $venda->lucro());
    }

    public function test_saida_sem_valor_de_venda_nao_tem_lucro(): void
    {
        $perda = $this->saida(quantidade: 3, custoUnitario: 20.0, valorUnitario: null, motivo: Motivo::Perda);

        $this->assertNull($perda->lucro());
    }

    public function test_motivo_de_saida_nao_vale_para_entrada(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Movimentacao(1, 1, 'Cimento', TipoMovimentacao::Entrada, Motivo::Venda, 5, 0, 5, 10.0);
    }

    public function test_ajuste_vale_para_entrada_e_saida(): void
    {
        $this->assertTrue(Motivo::Ajuste->servePara(TipoMovimentacao::Entrada));
        $this->assertTrue(Motivo::Ajuste->servePara(TipoMovimentacao::Saida));
    }

    private function saida(int $quantidade, float $custoUnitario, ?float $valorUnitario, Motivo $motivo = Motivo::Venda): Movimentacao
    {
        return new Movimentacao(1, 1, 'Cimento', TipoMovimentacao::Saida, $motivo, $quantidade, 10, 10 - $quantidade, $custoUnitario, $valorUnitario);
    }
}
