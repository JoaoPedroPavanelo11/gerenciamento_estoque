<?php

namespace Tests\Unit\Estoque;

use App\Estoque\Dominio\CustoJaInformado;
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

    public function test_cadastro_comeca_com_o_custo_informado_e_sem_pendencia(): void
    {
        $produto = Produto::cadastrar(7, 'Areia', 10, 3, 'Saco de 20kg', 8, 6.5);

        $this->assertSame(7, $produto->usuarioId());
        $this->assertSame('Areia', $produto->nome());
        $this->assertSame(10.0, $produto->preco());
        $this->assertSame(3, $produto->categoriaId());
        $this->assertSame(8, $produto->quantidade());
        $this->assertSame(6.5, $produto->custoMedio());
        $this->assertFalse($produto->custoPendente());
    }

    public function test_produto_recem_cadastrado_ainda_nao_tem_id(): void
    {
        $produto = Produto::cadastrar(7, 'Areia', 10, 3, null, 8, 6.5);

        $this->expectException(\LogicException::class);

        $produto->id();
    }

    public function test_cadastro_recusa_nome_vazio_preco_ou_quantidade_negativos(): void
    {
        $invalidos = [
            fn () => Produto::cadastrar(7, '   ', 10, 3, null, 8, 6.5),
            fn () => Produto::cadastrar(7, 'Areia', -1, 3, null, 8, 6.5),
            fn () => Produto::cadastrar(7, 'Areia', 10, 3, null, -1, 6.5),
            fn () => Produto::cadastrar(7, 'Areia', 10, 3, null, 8, -1),
        ];

        foreach ($invalidos as $cadastro) {
            try {
                $cadastro();
                $this->fail('O cadastro deveria ter sido recusado.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_editar_troca_os_dados_mas_nao_a_quantidade(): void
    {
        $produto = $this->produto(10, 5);

        $produto->editar('Cimento CP-II', 45.9, 2, 'Saco de 50kg', 5, 3);

        $this->assertSame('Cimento CP-II', $produto->nome());
        $this->assertSame(45.9, $produto->preco());
        $this->assertSame(2, $produto->categoriaId());
        $this->assertSame('Saco de 50kg', $produto->descricao());
        $this->assertSame(10, $produto->quantidade());
        $this->assertSame(5, $produto->estoqueMinimo());
        $this->assertSame(3, $produto->fornecedorId());
    }

    public function test_cada_produto_tem_o_proprio_estoque_minimo(): void
    {
        $parafuso = Produto::cadastrar(1, 'Parafuso', 0.5, 1, null, 80, 0.2, estoqueMinimo: 100);
        $betoneira = Produto::cadastrar(1, 'Betoneira', 2500, 1, null, 2, 1800, estoqueMinimo: 1);

        $this->assertTrue($parafuso->estoqueBaixo());
        $this->assertFalse($betoneira->estoqueBaixo());
    }

    public function test_produto_esgotado_nao_conta_como_estoque_baixo(): void
    {
        $this->assertFalse($this->produto(0, 5)->estoqueBaixo());
    }

    public function test_estoque_minimo_negativo_lanca_excecao(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Produto::cadastrar(1, 'Areia', 10, 1, null, 5, 6, estoqueMinimo: -1);
    }

    public function test_editar_recusa_preco_negativo(): void
    {
        $produto = $this->produto(10, 5);

        $this->expectException(\InvalidArgumentException::class);

        $produto->editar('Cimento', -5, 2, null, 10, null);
    }

    public function test_informar_custo_corrige_o_custo_e_tira_a_pendencia(): void
    {
        $produto = $this->produto(10, 0, custoPendente: true);

        $produto->informarCusto(18.5);

        $this->assertSame(18.5, $produto->custoMedio());
        $this->assertFalse($produto->custoPendente());
    }

    public function test_informar_custo_sem_pendencia_e_recusado(): void
    {
        $produto = $this->produto(10, 5);

        $this->expectException(CustoJaInformado::class);

        $produto->informarCusto(18.5);
    }

    public function test_definir_categoria_so_vale_para_produto_sem_categoria(): void
    {
        $semCategoria = $this->produto(10, 5);
        $semCategoria->definirCategoria(4);
        $this->assertSame(4, $semCategoria->categoriaId());

        $this->expectException(\DomainException::class);
        $semCategoria->definirCategoria(5);
    }

    private function produto(int $quantidade, float $custoMedio, bool $custoPendente = false): Produto
    {
        return new Produto(1, 1, 'Cimento', $quantidade, $custoMedio, $custoPendente);
    }
}
