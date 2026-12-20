<?php

namespace Tests\Feature;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Produto;
use App\Models\Categoria;
use App\Models\HistoricoProduto;
use App\Models\Produto as ProdutoModel;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentProdutoRepositorioTest extends TestCase
{
    use RefreshDatabase;

    private ProdutoRepositorio $repositorio;

    private Usuario $usuario;

    private int $categoriaId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repositorio = app(ProdutoRepositorio::class);
        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->categoriaId = Categoria::firstOrCreate(['slug' => 'material'], ['nome' => 'Material'])->id;
    }

    public function test_adicionar_grava_devolve_com_id_e_registra_o_cadastro(): void
    {
        $produto = $this->repositorio->adicionar(
            Produto::cadastrar($this->usuario->id, 'Areia', 10, $this->categoriaId, 'Saco 20kg', 8, 6.5)
        );

        $modelo = ProdutoModel::findOrFail($produto->id());
        $this->assertSame('Areia', $modelo->nome);
        $this->assertSame($this->usuario->id, $modelo->usuario_id);
        $this->assertSame($this->categoriaId, $modelo->categoria_id);
        $this->assertEquals(6.5, (float) $modelo->custo_medio);
        $this->assertSame('cadastrado', HistoricoProduto::sole()->acao);
    }

    public function test_salvar_registra_so_o_que_mudou_no_historico(): void
    {
        $produto = $this->repositorio->adicionar(Produto::cadastrar($this->usuario->id, 'Areia', 10, $this->categoriaId, null, 8, 6.5));

        $produto->editar('Areia fina', 10, $this->categoriaId, null, 10, null);
        $this->repositorio->salvar($produto);

        $edicao = HistoricoProduto::where('acao', 'editado')->sole();
        $this->assertSame(['nome' => 'Areia'], $edicao->antes);
        $this->assertSame(['nome' => 'Areia fina'], $edicao->depois);
    }

    public function test_atualizar_saldo_nao_entra_no_historico(): void
    {
        $produto = $this->repositorio->adicionar(Produto::cadastrar($this->usuario->id, 'Areia', 10, $this->categoriaId, null, 8, 6.5));

        $produto->ajustarPara(3);
        $this->repositorio->atualizarSaldo($produto);

        $this->assertSame(3, ProdutoModel::find($produto->id())->quantidade);
        $this->assertSame(0, HistoricoProduto::where('acao', 'editado')->count());
    }

    public function test_remover_apaga_e_registra_a_exclusao(): void
    {
        $produto = $this->repositorio->adicionar(Produto::cadastrar($this->usuario->id, 'Areia', 10, $this->categoriaId, null, 8, 6.5));

        $this->repositorio->remover($produto->id());

        $this->assertNull(ProdutoModel::find($produto->id()));
        $this->assertSame(1, HistoricoProduto::where('acao', 'excluido')->count());
    }
}
