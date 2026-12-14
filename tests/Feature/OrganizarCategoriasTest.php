<?php

namespace Tests\Feature;

use App\Models\HistoricoProduto;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizarCategoriasTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    private Produto $martelo;

    private Produto $sabao;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);

        // Produtos de antes da categoria ser obrigatória
        $this->martelo = $this->usuario->produtos()->create(['nome' => 'Martelo', 'preco' => 30, 'quantidade' => 4]);
        $this->sabao = $this->usuario->produtos()->create(['nome' => 'Sabão', 'preco' => 5, 'quantidade' => 20]);
        $this->usuario->produtos()->create(['nome' => 'Esgotado', 'preco' => 5, 'quantidade' => 0]);
    }

    public function test_dashboard_avisa_quantos_produtos_em_estoque_estao_sem_categoria(): void
    {
        $this->actingAs($this->usuario)->get('/produtos')
            ->assertSee('2 produtos em estoque estão sem categoria')
            ->assertSee('Organizar agora')
            ->assertSee('Escolher categoria');
    }

    public function test_sem_pendentes_nao_mostra_o_aviso(): void
    {
        $this->martelo->update(['categoria_id' => $this->categoriaId('ferramentas')]);
        $this->sabao->update(['categoria_id' => $this->categoriaId('limpeza')]);

        $this->actingAs($this->usuario)->get('/produtos')
            ->assertDontSee('sem categoria')
            ->assertDontSee('Escolher categoria');
    }

    public function test_quem_entra_pela_chave_nao_ve_o_aviso(): void
    {
        $visitante = Usuario::create(['nome' => 'Cliente', 'email' => 'cliente@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->actingAs($visitante)
            ->withSession(['acessos' => [$this->usuario->id => $this->usuario->chave_acesso]])
            ->get("/empresas/{$this->usuario->id}/produtos")
            ->assertOk()
            ->assertDontSee('Organizar agora')
            ->assertDontSee('Escolher categoria');
    }

    public function test_tela_lista_so_os_pendentes_com_estoque(): void
    {
        $this->actingAs($this->usuario)->get('/produtos/categorias')
            ->assertOk()
            ->assertSeeInOrder(['Martelo', 'Sabão'])
            ->assertDontSee('Esgotado');
    }

    public function test_tela_sem_pendentes_volta_para_o_dashboard(): void
    {
        $outro = Usuario::create(['nome' => 'Nova', 'email' => 'nova@teste.com', 'telefone' => '3', 'password' => 'senha12345']);

        $this->actingAs($outro)->get('/produtos/categorias')->assertRedirect('/produtos');
    }

    public function test_salvar_todos_organiza_e_registra_no_historico(): void
    {
        $this->actingAs($this->usuario)
            ->put('/produtos/categorias', ['categorias' => [
                $this->martelo->id => $this->categoriaId('ferramentas'),
                $this->sabao->id => $this->categoriaId('limpeza'),
            ]])
            ->assertRedirect('/produtos')
            ->assertSessionHas('msg', '2 produtos organizados. Todos os produtos em estoque têm categoria.');

        $this->assertSame('Ferramentas', $this->martelo->fresh()->categoria->nome);
        $this->assertSame('Limpeza', $this->sabao->fresh()->categoria->nome);
        $this->assertSame(2, HistoricoProduto::where('acao', 'editado')->count());
    }

    public function test_produto_deixado_em_branco_continua_pendente(): void
    {
        $this->actingAs($this->usuario)
            ->put('/produtos/categorias', ['categorias' => [
                $this->martelo->id => $this->categoriaId('ferramentas'),
                $this->sabao->id => '',
            ]])
            ->assertRedirect('/produtos/categorias')
            ->assertSessionHas('msg', '1 produto organizado. Faltam alguns, escolha a categoria deles abaixo.');

        $this->assertNull($this->sabao->fresh()->categoria_id);
    }

    public function test_tudo_em_branco_volta_com_erro(): void
    {
        $this->actingAs($this->usuario)
            ->from('/produtos/categorias')
            ->put('/produtos/categorias', ['categorias' => [$this->martelo->id => '']])
            ->assertRedirect('/produtos/categorias')
            ->assertSessionHasErrors(['categorias' => 'Escolha a categoria de pelo menos um produto.']);
    }

    public function test_categoria_inventada_e_recusada(): void
    {
        $this->actingAs($this->usuario)
            ->put('/produtos/categorias', ['categorias' => [$this->martelo->id => 999]])
            ->assertSessionHasErrors("categorias.{$this->martelo->id}");

        $this->assertNull($this->martelo->fresh()->categoria_id);
    }

    public function test_nao_mexe_em_produto_de_outra_empresa(): void
    {
        $outra = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '4', 'password' => 'senha12345']);
        $alheio = $outra->produtos()->create(['nome' => 'Alheio', 'preco' => 1, 'quantidade' => 3]);

        $this->actingAs($this->usuario)
            ->put('/produtos/categorias', ['categorias' => [
                $alheio->id => $this->categoriaId('outros'),
                $this->martelo->id => $this->categoriaId('ferramentas'),
            ]]);

        $this->assertNull($alheio->fresh()->categoria_id);
        $this->assertNotNull($this->martelo->fresh()->categoria_id);
    }

    public function test_produto_que_ja_tem_categoria_nao_e_trocado_por_aqui(): void
    {
        $this->martelo->update(['categoria_id' => $this->categoriaId('ferramentas')]);

        $this->actingAs($this->usuario)
            ->put('/produtos/categorias', ['categorias' => [$this->martelo->id => $this->categoriaId('outros')]]);

        $this->assertSame($this->categoriaId('ferramentas'), $this->martelo->fresh()->categoria_id);
    }
}
