<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstoquePorEmpresaTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $ana;

    private Usuario $bruno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = Usuario::create(['nome' => 'Loja da Ana', 'email' => 'ana@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->bruno = Usuario::create(['nome' => 'Loja do Bruno', 'email' => 'bruno@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->criarProduto($this->ana, 'Teclado da Ana');
        $this->criarProduto($this->bruno, 'Mouse do Bruno');
    }

    private function criarProduto(Usuario $dono, string $nome): Produto
    {
        $produto = new Produto(['nome' => $nome, 'preco' => 10, 'quantidade' => 5]);
        $dono->produtos()->save($produto);

        return $produto;
    }

    public function test_cada_usuario_ve_so_os_proprios_produtos(): void
    {
        $this->actingAs($this->ana)->get('/produtos')
            ->assertOk()
            ->assertSee('Teclado da Ana')
            ->assertDontSee('Mouse do Bruno');
    }

    public function test_produto_novo_fica_com_o_usuario_logado(): void
    {
        $this->actingAs($this->ana)->post('/produtos', ['categoria_id' => $this->categoriaId(), 'nome' => 'Monitor', 'preco' => 900, 'quantidade' => 2, 'custo_unitario' => 700]);

        $this->assertSame($this->ana->id, Produto::where('nome', 'Monitor')->first()->usuario_id);
    }

    public function test_sem_chave_nao_ve_estoque_de_outra_empresa(): void
    {
        $this->actingAs($this->ana)->get("/empresas/{$this->bruno->id}/produtos")
            ->assertRedirect('/produtos');
    }

    public function test_chave_errada_nao_libera(): void
    {
        $this->actingAs($this->ana)->post('/empresas/acessar', ['chave' => 'AAAAA-AAAAA'])
            ->assertSessionHasErrors('chave');

        $this->get("/empresas/{$this->bruno->id}/produtos")->assertRedirect('/produtos');
    }

    public function test_chave_certa_libera_o_estoque_da_outra_empresa(): void
    {
        $this->actingAs($this->ana)
            ->post('/empresas/acessar', ['chave' => strtolower($this->bruno->chave_acesso)])
            ->assertRedirect("/empresas/{$this->bruno->id}/produtos");

        $this->get("/empresas/{$this->bruno->id}/produtos")
            ->assertOk()
            ->assertSee('Mouse do Bruno')
            ->assertDontSee('Teclado da Ana')
            ->assertSee('somente leitura');
    }

    public function test_trocar_chave_derruba_quem_usava_a_antiga(): void
    {
        $this->actingAs($this->ana)->post('/empresas/acessar', ['chave' => $this->bruno->chave_acesso]);
        $this->get("/empresas/{$this->bruno->id}/produtos")->assertOk();

        $this->bruno->trocarChaveAcesso();

        $this->get("/empresas/{$this->bruno->id}/produtos")->assertRedirect('/produtos');
    }

    public function test_nao_edita_produto_de_outro_usuario(): void
    {
        $produtoDoBruno = Produto::where('nome', 'Mouse do Bruno')->first();

        $this->actingAs($this->ana)
            ->put("/produtos/{$produtoDoBruno->id}", ['nome' => 'Hackeado', 'preco' => 1, 'quantidade' => 1])
            ->assertNotFound();

        $this->assertSame('Mouse do Bruno', $produtoDoBruno->fresh()->nome);
    }

    public function test_dono_edita_o_proprio_produto(): void
    {
        $produtoDaAna = Produto::where('nome', 'Teclado da Ana')->first();

        $this->actingAs($this->ana)
            ->put("/produtos/{$produtoDaAna->id}", ['categoria_id' => $this->categoriaId(), 'nome' => 'Teclado novo', 'preco' => 20, 'quantidade' => 3])
            ->assertRedirect('/produtos');

        $this->assertSame('Teclado novo', $produtoDaAna->fresh()->nome);
    }
}
