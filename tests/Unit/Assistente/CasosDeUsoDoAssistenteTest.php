<?php

namespace Tests\Unit\Assistente;

use App\Assistente\Aplicacao\CancelarComando;
use App\Assistente\Aplicacao\ConfirmarComando;
use App\Assistente\Aplicacao\IdentificarNomes;
use App\Assistente\Aplicacao\ProporComando;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\MensagemNaoEntendida;
use App\Assistente\Dominio\NadaParaConfirmar;
use App\Assistente\Dominio\NomeNaoIdentificado;
use App\Assistente\Infraestrutura\InterpretadorDeComandosFixos;
use App\Estoque\Aplicacao\AjustarEstoque;
use App\Estoque\Aplicacao\CadastrarProduto;
use App\Estoque\Aplicacao\ExcluirProduto;
use App\Estoque\Aplicacao\RegistrarEntrada;
use App\Estoque\Aplicacao\RegistrarSaida;
use App\Estoque\Dominio\Motivo;
use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\SaldoInsuficiente;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Assistente\EmMemoria\BuscaDeCategoriasEmMemoria;
use Tests\Unit\Assistente\EmMemoria\BuscaDeProdutosEmMemoria;
use Tests\Unit\Assistente\EmMemoria\ComandoPendenteEmMemoria;
use Tests\Unit\Estoque\EmMemoria\MovimentacaoRepositorioEmMemoria;
use Tests\Unit\Estoque\EmMemoria\ProdutoRepositorioEmMemoria;
use Tests\Unit\Estoque\EmMemoria\TransacaoImediata;

class CasosDeUsoDoAssistenteTest extends TestCase
{
    private const DONO = 7;

    private ProdutoRepositorioEmMemoria $produtos;

    private MovimentacaoRepositorioEmMemoria $movimentacoes;

    private ComandoPendenteEmMemoria $pendente;

    private ProporComando $propor;

    private ConfirmarComando $confirmar;

    protected function setUp(): void
    {
        $this->produtos = new ProdutoRepositorioEmMemoria(
            new Produto(1, self::DONO, 'Areia', 10, 5.0, preco: 9.0, categoriaId: 3),
            new Produto(2, self::DONO, 'Cimento', 4, 30.0, preco: 42.0, categoriaId: 3),
            new Produto(3, 9, 'Martelo', 6, 20.0, preco: 35.0, categoriaId: 5),
        );
        $this->movimentacoes = new MovimentacaoRepositorioEmMemoria;
        $this->pendente = new ComandoPendenteEmMemoria;

        $nomes = new IdentificarNomes(new BuscaDeProdutosEmMemoria($this->produtos), new BuscaDeCategoriasEmMemoria);
        $transacao = new TransacaoImediata;

        $this->propor = new ProporComando(new InterpretadorDeComandosFixos, $nomes, $this->pendente);
        $this->confirmar = new ConfirmarComando(
            $this->pendente,
            $nomes,
            new RegistrarEntrada($this->produtos, $this->movimentacoes, $transacao),
            new RegistrarSaida($this->produtos, $this->movimentacoes, $transacao),
            new AjustarEstoque($this->produtos, $this->movimentacoes, $transacao),
            new CadastrarProduto($this->produtos, $this->movimentacoes, $transacao),
            new ExcluirProduto($this->produtos),
        );
    }

    public function test_propor_guarda_o_comando_e_nao_mexe_no_estoque(): void
    {
        $resposta = $this->propor->executar(self::DONO, 'entrada 20 areia a 6,50');

        $this->assertSame('Registrar a entrada de 20 un. de areia, a R$ 6,50 cada.', $resposta);
        $this->assertEquals(new Entrada('areia', 20, 6.5), $this->pendente->comando);
        $this->assertSame(10, $this->produtos->buscar(1)->quantidade());
        $this->assertSame([], $this->movimentacoes->registradas);
    }

    public function test_propor_recusa_produto_que_nao_existe(): void
    {
        $this->expectException(NomeNaoIdentificado::class);
        $this->expectExceptionMessage('Não encontrei nenhum produto chamado "Tijolo"');

        $this->propor->executar(self::DONO, 'saida 2 Tijolo');
    }

    public function test_produto_de_outra_empresa_nao_e_encontrado(): void
    {
        $this->expectException(NomeNaoIdentificado::class);

        $this->propor->executar(self::DONO, 'excluir Martelo');
    }

    public function test_cadastro_com_nome_repetido_e_recusado(): void
    {
        $this->expectException(NomeNaoIdentificado::class);
        $this->expectExceptionMessage('Já existe um produto chamado "areia"');

        $this->propor->executar(self::DONO, 'cadastrar areia, preço 10, custo 5, categoria Material');
    }

    public function test_cadastro_com_categoria_desconhecida_lista_as_categorias(): void
    {
        $this->expectException(NomeNaoIdentificado::class);
        $this->expectExceptionMessage('As categorias são: Material, Ferramentas.');

        $this->propor->executar(self::DONO, 'cadastrar Brita, preço 10, custo 5, categoria Pedras');
    }

    public function test_mensagem_nova_descarta_a_proposta_anterior(): void
    {
        $this->propor->executar(self::DONO, 'entrada 20 areia');

        try {
            $this->propor->executar(self::DONO, 'bom dia');
        } catch (MensagemNaoEntendida) {
        }

        $this->assertNull($this->pendente->comando);
    }

    public function test_confirmar_entrada_soma_e_marca_que_veio_do_assistente(): void
    {
        $this->propor->executar(self::DONO, 'entrada 20 areia a 6,50');

        $resposta = $this->confirmar->executar(self::DONO);

        $this->assertSame('Entrada registrada. Agora há 30 un. de Areia.', $resposta);
        $this->assertSame(30, $this->produtos->buscar(1)->quantidade());
        $this->assertSame(Motivo::Compra, $this->movimentacoes->registradas[0]->motivo);
        $this->assertSame(ConfirmarComando::OBSERVACAO, $this->movimentacoes->registradas[0]->observacao);
        $this->assertNull($this->pendente->comando);
    }

    public function test_confirmar_saida_registra_venda(): void
    {
        $this->propor->executar(self::DONO, 'saida 3 cimento a 42');

        $this->assertSame('Saída registrada. Agora há 1 un. de Cimento.', $this->confirmar->executar(self::DONO));
        $this->assertSame(Motivo::Venda, $this->movimentacoes->registradas[0]->motivo);
        $this->assertSame(42.0, $this->movimentacoes->registradas[0]->valorUnitario);
    }

    public function test_saida_maior_que_o_saldo_falha_e_descarta_o_comando(): void
    {
        $this->propor->executar(self::DONO, 'saida 50 cimento');

        try {
            $this->confirmar->executar(self::DONO);
            $this->fail('Deveria faltar saldo.');
        } catch (SaldoInsuficiente) {
        }

        $this->assertSame(4, $this->produtos->buscar(2)->quantidade());
        $this->assertNull($this->pendente->comando);
    }

    public function test_confirmar_ajuste(): void
    {
        $this->propor->executar(self::DONO, 'ajustar areia para 7');

        $this->assertSame('Estoque ajustado. Agora há 7 un. de Areia.', $this->confirmar->executar(self::DONO));
    }

    public function test_ajuste_para_o_mesmo_saldo_nao_muda_nada(): void
    {
        $this->propor->executar(self::DONO, 'ajustar areia para 10');

        $this->assertSame('O estoque de areia já estava em 10 un. Nada mudou.', $this->confirmar->executar(self::DONO));
        $this->assertSame([], $this->movimentacoes->registradas);
    }

    public function test_confirmar_cadastro(): void
    {
        $this->propor->executar(self::DONO, 'cadastrar Brita, preço 12, custo 7,50, 8 unidades, categoria material');

        $this->assertSame('Brita cadastrado com 8 un.', $this->confirmar->executar(self::DONO));

        $brita = $this->produtos->buscar(4);
        $this->assertSame(self::DONO, $brita->usuarioId());
        $this->assertSame(3, $brita->categoriaId());
        $this->assertSame(7.5, $brita->custoMedio());
        $this->assertSame(Motivo::EstoqueInicial, $this->movimentacoes->registradas[0]->motivo);
    }

    public function test_confirmar_exclusao(): void
    {
        $this->propor->executar(self::DONO, 'excluir cimento');

        $this->assertSame('cimento foi para a lixeira.', $this->confirmar->executar(self::DONO));
        $this->assertNull($this->produtos->buscar(2));
    }

    public function test_confirmar_sem_nada_pendente(): void
    {
        $this->expectException(NadaParaConfirmar::class);

        $this->confirmar->executar(self::DONO);
    }

    public function test_cancelar_descarta_o_comando(): void
    {
        $this->propor->executar(self::DONO, 'excluir cimento');

        $this->assertSame('Tudo bem, nada foi alterado.', (new CancelarComando($this->pendente))->executar());
        $this->assertNull($this->pendente->comando);
        $this->assertNotNull($this->produtos->buscar(2));
    }
}
