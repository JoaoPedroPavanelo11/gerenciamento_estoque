<?php

namespace Tests\Unit\Assistente;

use App\Assistente\Aplicacao\CancelarComando;
use App\Assistente\Aplicacao\ConfirmarComando;
use App\Assistente\Aplicacao\IdentificarNomes;
use App\Assistente\Aplicacao\ListarOpcoes;
use App\Assistente\Aplicacao\ProporComando;
use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Entrada;
use App\Assistente\Dominio\NadaParaConfirmar;
use App\Assistente\Dominio\NomeNaoIdentificado;
use App\Estoque\Aplicacao\AjustarEstoque;
use App\Estoque\Aplicacao\CadastrarProduto;
use App\Estoque\Aplicacao\EditarProduto;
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

    private const AREIA = 1;

    private const CIMENTO = 2;

    private const MARTELO_DE_OUTRA_EMPRESA = 3;

    private const MATERIAL = 3;

    private ProdutoRepositorioEmMemoria $produtos;

    private MovimentacaoRepositorioEmMemoria $movimentacoes;

    private ComandoPendenteEmMemoria $pendente;

    private ProporComando $propor;

    private ConfirmarComando $confirmar;

    private ListarOpcoes $opcoes;

    protected function setUp(): void
    {
        $this->produtos = new ProdutoRepositorioEmMemoria(
            new Produto(self::AREIA, self::DONO, 'Areia', 10, 5.0, preco: 9.0, categoriaId: 3),
            new Produto(self::CIMENTO, self::DONO, 'Cimento', 4, 30.0, preco: 42.0, categoriaId: 3),
            new Produto(self::MARTELO_DE_OUTRA_EMPRESA, 9, 'Martelo', 6, 20.0, preco: 35.0, categoriaId: 5),
        );
        $this->movimentacoes = new MovimentacaoRepositorioEmMemoria;
        $this->pendente = new ComandoPendenteEmMemoria;

        $buscaDeProdutos = new BuscaDeProdutosEmMemoria($this->produtos);
        $buscaDeCategorias = new BuscaDeCategoriasEmMemoria;
        $nomes = new IdentificarNomes($buscaDeProdutos, $buscaDeCategorias);
        $transacao = new TransacaoImediata;

        $this->propor = new ProporComando($nomes, $this->pendente);
        $this->opcoes = new ListarOpcoes($buscaDeProdutos, $buscaDeCategorias);
        $this->confirmar = new ConfirmarComando(
            $this->pendente,
            $nomes,
            new RegistrarEntrada($this->produtos, $this->movimentacoes, $transacao),
            new RegistrarSaida($this->produtos, $this->movimentacoes, $transacao),
            new AjustarEstoque($this->produtos, $this->movimentacoes, $transacao),
            new CadastrarProduto($this->produtos, $this->movimentacoes, $transacao),
            new EditarProduto($this->produtos, $transacao),
            new ExcluirProduto($this->produtos),
        );
    }

    public function test_opcoes_trazem_so_os_produtos_do_usuario_e_as_categorias(): void
    {
        $opcoes = $this->opcoes->executar(self::DONO);

        $this->assertSame(['Areia', 'Cimento'], array_column($opcoes['produtos'], 'nome'));
        $this->assertSame(['id' => self::AREIA, 'nome' => 'Areia', 'quantidade' => 10, 'preco' => 9.0, 'custoMedio' => 5.0, 'categoriaId' => self::MATERIAL, 'descricao' => null], $opcoes['produtos'][0]);
        $this->assertSame([['id' => 3, 'nome' => 'Material'], ['id' => 5, 'nome' => 'Ferramentas']], $opcoes['categorias']);
    }

    public function test_propor_guarda_o_comando_com_o_nome_e_nao_mexe_no_estoque(): void
    {
        $resposta = $this->propor->entrada(self::DONO, self::AREIA, 20, 6.5);

        $this->assertSame('Registrar a entrada de 20 un. de Areia, a R$ 6,50 cada.', $resposta);
        $this->assertEquals(new Entrada(self::AREIA, 'Areia', 20, 6.5), $this->pendente->comando);
        $this->assertSame(10, $this->produtos->buscar(self::AREIA)->quantidade());
        $this->assertSame([], $this->movimentacoes->registradas);
    }

    public function test_propor_recusa_produto_que_nao_existe(): void
    {
        $this->expectException(NomeNaoIdentificado::class);
        $this->expectExceptionMessage('Não encontrei esse produto no seu estoque.');

        $this->propor->saida(self::DONO, 99, 2, null);
    }

    public function test_produto_de_outra_empresa_nao_e_encontrado(): void
    {
        $this->expectException(NomeNaoIdentificado::class);

        $this->propor->exclusao(self::DONO, self::MARTELO_DE_OUTRA_EMPRESA);
    }

    public function test_cadastro_com_nome_repetido_e_recusado(): void
    {
        $this->expectException(NomeNaoIdentificado::class);
        $this->expectExceptionMessage('Já existe um produto chamado "areia"');

        $this->propor->cadastro(self::DONO, 'areia', 0, 10.0, 5.0, self::MATERIAL);
    }

    public function test_nome_de_produto_de_outra_empresa_pode_ser_cadastrado(): void
    {
        $this->propor->cadastro(self::DONO, 'Martelo', 0, 35.0, 20.0, self::MATERIAL);

        $this->assertInstanceOf(Cadastro::class, $this->pendente->comando);
    }

    public function test_cadastro_com_categoria_que_nao_existe_e_recusado(): void
    {
        $this->expectException(NomeNaoIdentificado::class);
        $this->expectExceptionMessage('Essa categoria não existe.');

        $this->propor->cadastro(self::DONO, 'Brita', 0, 10.0, 5.0, 99);
    }

    public function test_proposta_com_erro_descarta_a_anterior(): void
    {
        $this->propor->entrada(self::DONO, self::AREIA, 20, null);

        try {
            $this->propor->exclusao(self::DONO, 99);
        } catch (NomeNaoIdentificado) {
        }

        $this->assertNull($this->pendente->comando);
    }

    public function test_confirmar_entrada_soma_e_marca_que_veio_do_assistente(): void
    {
        $this->propor->entrada(self::DONO, self::AREIA, 20, 6.5);

        $resposta = $this->confirmar->executar(self::DONO);

        $this->assertSame('Entrada registrada. Agora há 30 un. de Areia.', $resposta);
        $this->assertSame(30, $this->produtos->buscar(self::AREIA)->quantidade());
        $this->assertSame(Motivo::Compra, $this->movimentacoes->registradas[0]->motivo);
        $this->assertSame(ConfirmarComando::OBSERVACAO, $this->movimentacoes->registradas[0]->observacao);
        $this->assertNull($this->pendente->comando);
    }

    public function test_confirmar_saida_registra_venda(): void
    {
        $this->propor->saida(self::DONO, self::CIMENTO, 3, 42.0);

        $this->assertSame('Saída registrada. Agora há 1 un. de Cimento.', $this->confirmar->executar(self::DONO));
        $this->assertSame(Motivo::Venda, $this->movimentacoes->registradas[0]->motivo);
        $this->assertSame(42.0, $this->movimentacoes->registradas[0]->valorUnitario);
    }

    public function test_saida_maior_que_o_saldo_falha_e_descarta_o_comando(): void
    {
        $this->propor->saida(self::DONO, self::CIMENTO, 50, null);

        try {
            $this->confirmar->executar(self::DONO);
            $this->fail('Deveria faltar saldo.');
        } catch (SaldoInsuficiente) {
        }

        $this->assertSame(4, $this->produtos->buscar(self::CIMENTO)->quantidade());
        $this->assertNull($this->pendente->comando);
    }

    public function test_confirmar_ajuste(): void
    {
        $this->propor->ajuste(self::DONO, self::AREIA, 7);

        $this->assertSame('Estoque ajustado. Agora há 7 un. de Areia.', $this->confirmar->executar(self::DONO));
    }

    public function test_ajuste_para_o_mesmo_saldo_nao_muda_nada(): void
    {
        $this->propor->ajuste(self::DONO, self::AREIA, 10);

        $this->assertSame('O estoque de Areia já estava em 10 un. Nada mudou.', $this->confirmar->executar(self::DONO));
        $this->assertSame([], $this->movimentacoes->registradas);
    }

    public function test_confirmar_cadastro(): void
    {
        $this->propor->cadastro(self::DONO, 'Brita', 8, 12.0, 7.5, self::MATERIAL);

        $this->assertSame('Brita cadastrado com 8 un.', $this->confirmar->executar(self::DONO));

        $brita = $this->produtos->buscar(4);
        $this->assertSame(self::DONO, $brita->usuarioId());
        $this->assertSame(self::MATERIAL, $brita->categoriaId());
        $this->assertSame(12.0, $brita->preco());
        $this->assertSame(7.5, $brita->custoMedio());
        $this->assertSame(Motivo::EstoqueInicial, $this->movimentacoes->registradas[0]->motivo);
    }

    public function test_cadastro_confere_o_nome_de_novo_ao_confirmar(): void
    {
        $this->propor->cadastro(self::DONO, 'Brita', 0, 12.0, 7.5, self::MATERIAL);
        $this->produtos->adicionar(Produto::cadastrar(self::DONO, 'Brita', 12.0, self::MATERIAL, null, 0, 7.5));

        $this->expectException(NomeNaoIdentificado::class);

        $this->confirmar->executar(self::DONO);
    }

    public function test_confirmar_edicao(): void
    {
        $resposta = $this->propor->edicao(self::DONO, self::AREIA, 'Areia fina', 11.0, 5, 'Saco de 20 kg');

        $this->assertSame('Editar o produto Areia: nome Areia fina, preço R$ 11,00, categoria Ferramentas.', $resposta);
        $this->assertSame('Areia fina foi atualizado.', $this->confirmar->executar(self::DONO));

        $areia = $this->produtos->buscar(self::AREIA);
        $this->assertSame('Areia fina', $areia->nome());
        $this->assertSame(11.0, $areia->preco());
        $this->assertSame(5, $areia->categoriaId());
        $this->assertSame('Saco de 20 kg', $areia->descricao());
        $this->assertSame(10, $areia->quantidade());
    }

    public function test_edicao_pode_manter_o_mesmo_nome(): void
    {
        $this->propor->edicao(self::DONO, self::AREIA, 'AREIA', 9.0, self::MATERIAL, null);

        $this->assertSame('AREIA foi atualizado.', $this->confirmar->executar(self::DONO));
    }

    public function test_edicao_nao_pode_usar_o_nome_de_outro_produto(): void
    {
        $this->expectException(NomeNaoIdentificado::class);
        $this->expectExceptionMessage('Já existe um produto chamado "cimento"');

        $this->propor->edicao(self::DONO, self::AREIA, 'cimento', 9.0, self::MATERIAL, null);
    }

    public function test_edicao_de_produto_de_outra_empresa_e_recusada(): void
    {
        $this->expectException(NomeNaoIdentificado::class);

        $this->propor->edicao(self::DONO, self::MARTELO_DE_OUTRA_EMPRESA, 'Martelo', 35.0, self::MATERIAL, null);
    }

    public function test_confirmar_exclusao(): void
    {
        $this->propor->exclusao(self::DONO, self::CIMENTO);

        $this->assertSame('Cimento foi excluído.', $this->confirmar->executar(self::DONO));
        $this->assertNull($this->produtos->buscar(self::CIMENTO));
    }

    public function test_confirmar_sem_nada_pendente(): void
    {
        $this->expectException(NadaParaConfirmar::class);

        $this->confirmar->executar(self::DONO);
    }

    public function test_cancelar_descarta_o_comando(): void
    {
        $this->propor->exclusao(self::DONO, self::CIMENTO);

        $this->assertSame('Tudo bem, nada foi alterado.', (new CancelarComando($this->pendente))->executar());
        $this->assertNull($this->pendente->comando);
        $this->assertNotNull($this->produtos->buscar(self::CIMENTO));
    }
}
