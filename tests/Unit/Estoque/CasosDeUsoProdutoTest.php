<?php

namespace Tests\Unit\Estoque;

use App\Estoque\Aplicacao\CadastrarProduto;
use App\Estoque\Aplicacao\EditarProduto;
use App\Estoque\Aplicacao\ExcluirProduto;
use App\Estoque\Aplicacao\InformarCusto;
use App\Estoque\Aplicacao\OrganizarCategorias;
use App\Estoque\Dominio\CustoJaInformado;
use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\Produto;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Estoque\EmMemoria\MovimentacaoRepositorioEmMemoria;
use Tests\Unit\Estoque\EmMemoria\ProdutoRepositorioEmMemoria;
use Tests\Unit\Estoque\EmMemoria\TransacaoImediata;

class CasosDeUsoProdutoTest extends TestCase
{
    private ProdutoRepositorioEmMemoria $produtos;

    private MovimentacaoRepositorioEmMemoria $movimentacoes;

    protected function setUp(): void
    {
        $this->produtos = new ProdutoRepositorioEmMemoria(
            new Produto(1, 7, 'Cimento', 10, 20.0, preco: 40.0, categoriaId: 2),
            new Produto(2, 7, 'Martelo antigo', 3, 0.0, custoPendente: true, preco: 25.0),
            new Produto(3, 9, 'Produto de outra loja', 5, 10.0, preco: 15.0),
        );
        $this->movimentacoes = new MovimentacaoRepositorioEmMemoria;
    }

    public function test_cadastro_com_quantidade_registra_o_estoque_inicial(): void
    {
        $produto = $this->cadastrar()->executar(7, 'Areia', 10.0, 3, null, 8, 6.5);

        $this->assertSame(4, $produto->id());
        $this->assertSame('Areia', $this->produtos->buscar(4)->nome());
        $this->assertCount(1, $this->movimentacoes->registradas);
        $this->assertSame(Motivo::EstoqueInicial, $this->movimentacoes->registradas[0]->motivo);
        $this->assertSame(4, $this->movimentacoes->registradas[0]->produtoId);
    }

    public function test_cadastro_sem_quantidade_nao_registra_movimentacao(): void
    {
        $this->cadastrar()->executar(7, 'Areia', 10.0, 3, null, 0, 6.5);

        $this->assertSame([], $this->movimentacoes->registradas);
    }

    public function test_edicao_salva_com_historico(): void
    {
        $editar = new EditarProduto($this->produtos, new TransacaoImediata);

        $editar->executar(1, 'Cimento CP-II', 45.0, 2, null, 4, null);

        $this->assertSame('Cimento CP-II', $this->produtos->buscar(1)->nome());
        $this->assertSame(4, $this->produtos->buscar(1)->estoqueMinimo());
        $this->assertSame([1], $this->produtos->salvosComHistorico);
    }

    public function test_excluir_remove_o_produto(): void
    {
        (new ExcluirProduto($this->produtos))->executar(1);

        $this->assertNull($this->produtos->buscar(1));
    }

    public function test_informar_custo_de_produto_pendente(): void
    {
        $informar = new InformarCusto($this->produtos, new TransacaoImediata);

        $informar->executar(2, 12.0);

        $this->assertSame(12.0, $this->produtos->buscar(2)->custoMedio());
        $this->assertFalse($this->produtos->buscar(2)->custoPendente());
    }

    public function test_informar_custo_de_produto_sem_pendencia_nao_salva(): void
    {
        $informar = new InformarCusto($this->produtos, new TransacaoImediata);

        try {
            $informar->executar(1, 99.0);
            $this->fail('O custo já tinha sido informado.');
        } catch (CustoJaInformado) {
        }

        $this->assertSame(20.0, $this->produtos->buscar(1)->custoMedio());
        $this->assertSame([], $this->produtos->salvosComHistorico);
    }

    public function test_organizar_so_mexe_nos_produtos_do_usuario_sem_categoria(): void
    {
        $organizar = new OrganizarCategorias($this->produtos, new TransacaoImediata);

        $total = $organizar->executar(7, [1 => 5, 2 => 5, 3 => 5, 99 => 5]);

        $this->assertSame(1, $total);
        $this->assertSame(5, $this->produtos->buscar(2)->categoriaId());
        $this->assertSame(2, $this->produtos->buscar(1)->categoriaId());
        $this->assertNull($this->produtos->buscar(3)->categoriaId());
    }

    private function cadastrar(): CadastrarProduto
    {
        return new CadastrarProduto($this->produtos, $this->movimentacoes, new TransacaoImediata);
    }
}
