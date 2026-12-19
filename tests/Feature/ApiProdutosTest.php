<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiProdutosTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    private Produto $cimento;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->cimento = $this->usuario->produtos()->create(['nome' => 'Cimento', 'preco' => 39.9, 'quantidade' => 20, 'categoria_id' => $this->categoriaId()]);
        $this->usuario->produtos()->create(['nome' => 'Areia', 'preco' => 120, 'quantidade' => 3]);

        Sanctum::actingAs($this->usuario);
    }

    public function test_lista_os_produtos_em_json(): void
    {
        $this->getJson('/api/produtos')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nome', 'Areia')
            ->assertJsonPath('data.0.situacao', 'baixo')
            ->assertJsonPath('data.1.preco', 39.9)
            ->assertJsonMissingPath('data.0.custo_medio')
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);
    }

    public function test_busca_e_filtro_de_estoque_baixo(): void
    {
        $this->getJson('/api/produtos?busca=CIM')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Cimento');
        $this->getJson('/api/produtos?estoque_baixo=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Areia');
    }

    public function test_mostra_um_produto(): void
    {
        $this->getJson("/api/produtos/{$this->cimento->id}")
            ->assertOk()
            ->assertJsonPath('data.nome', 'Cimento')
            ->assertJsonPath('data.categoria', 'Outros');
    }

    public function test_produto_de_outro_usuario_da_404(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);
        $martelo = $outro->produtos()->create(['nome' => 'Martelo', 'preco' => 35, 'quantidade' => 4]);

        $this->getJson("/api/produtos/{$martelo->id}")->assertNotFound();
        $this->postJson("/api/produtos/{$martelo->id}/movimentacoes", ['tipo' => 'saida', 'quantidade' => 1, 'motivo' => 'venda'])->assertNotFound();

        $this->assertSame(4, $martelo->refresh()->quantidade);
    }

    public function test_registra_uma_venda(): void
    {
        $this->postJson("/api/produtos/{$this->cimento->id}/movimentacoes", [
            'tipo' => 'saida',
            'quantidade' => 5,
            'motivo' => 'venda',
            'valor_unitario' => 45,
        ])
            ->assertCreated()
            ->assertJson(['tipo' => 'saida', 'saldo_anterior' => 20, 'saldo_atual' => 15]);

        $this->assertSame(15, $this->cimento->refresh()->quantidade);
        $this->assertDatabaseHas('movimentacoes', ['produto_id' => $this->cimento->id, 'motivo' => 'venda', 'observacao' => 'Registrado pela API']);
    }

    public function test_registra_uma_compra(): void
    {
        $this->postJson("/api/produtos/{$this->cimento->id}/movimentacoes", ['tipo' => 'entrada', 'quantidade' => 10, 'motivo' => 'compra', 'valor_unitario' => 30])
            ->assertCreated()
            ->assertJsonPath('saldo_atual', 30);
    }

    public function test_saida_maior_que_o_saldo_da_422(): void
    {
        $this->postJson("/api/produtos/{$this->cimento->id}/movimentacoes", ['tipo' => 'saida', 'quantidade' => 50, 'motivo' => 'venda'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantidade');

        $this->assertSame(20, $this->cimento->refresh()->quantidade);
    }

    public function test_motivo_precisa_combinar_com_o_tipo(): void
    {
        $this->postJson("/api/produtos/{$this->cimento->id}/movimentacoes", ['tipo' => 'entrada', 'quantidade' => 1, 'motivo' => 'venda'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('motivo');
    }

    public function test_produto_na_lixeira_some_da_api(): void
    {
        $this->cimento->delete();

        $this->getJson("/api/produtos/{$this->cimento->id}")->assertNotFound();
        $this->getJson('/api/produtos')->assertJsonCount(1, 'data');
    }
}
