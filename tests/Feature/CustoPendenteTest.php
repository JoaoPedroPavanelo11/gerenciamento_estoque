<?php

namespace Tests\Feature;

use App\Estoque\Aplicacao\InformarCusto;
use App\Models\HistoricoProduto;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustoPendenteTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    private Produto $produto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);

        // Simula um produto cadastrado antes do custo ser obrigatório
        $this->produto = $this->usuario->produtos()->create(['nome' => 'Mouse', 'preco' => 30, 'quantidade' => 10]);
        $this->produto->forceFill(['custo_pendente' => true])->saveQuietly();
    }

    public function test_lista_mostra_o_alerta_e_a_marcacao_no_produto(): void
    {
        $this->actingAs($this->usuario)->get('/produtos')
            ->assertSee('1 produto está sem custo informado')
            ->assertSee('Informar custo');
    }

    public function test_lista_sem_produtos_pendentes_nao_mostra_o_alerta(): void
    {
        app(InformarCusto::class)->executar($this->produto->id, 5);

        $this->actingAs($this->usuario)->get('/produtos')
            ->assertDontSee('sem custo informado')
            ->assertDontSee('Informar custo');
    }

    public function test_quem_entra_pela_chave_nao_ve_o_alerta(): void
    {
        $visitante = Usuario::create(['nome' => 'Cliente', 'email' => 'cliente@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->actingAs($visitante)
            ->withSession(['acessos' => [$this->usuario->id => $this->usuario->chave_acesso]])
            ->get("/empresas/{$this->usuario->id}/produtos")
            ->assertOk()
            ->assertSee('Mouse')
            ->assertDontSee('Informar custo');
    }

    public function test_informar_custo_corrige_o_custo_medio_e_tira_o_alerta(): void
    {
        $this->actingAs($this->usuario)
            ->put("/produtos/{$this->produto->id}/custo", ['custo' => '12,50'])
            ->assertRedirect("/produtos/{$this->produto->id}/movimentacoes");

        $produto = $this->produto->fresh();
        $this->assertEquals(12.50, (float) $produto->custo_medio);
        $this->assertFalse($produto->custo_pendente);
    }

    public function test_correcao_do_custo_fica_no_historico(): void
    {
        $this->actingAs($this->usuario)->put("/produtos/{$this->produto->id}/custo", ['custo' => '12,50']);

        $registro = HistoricoProduto::orderByDesc('id')->firstOrFail();
        $this->assertSame('editado', $registro->acao);
        $this->assertSame(['custo_medio' => '0.0000'], $registro->antes);
        $this->assertSame(['custo_medio' => '12.5000'], $registro->depois);
    }

    public function test_venda_depois_de_informar_o_custo_calcula_o_lucro_certo(): void
    {
        $this->actingAs($this->usuario)->put("/produtos/{$this->produto->id}/custo", ['custo' => '5']);
        $this->actingAs($this->usuario)->post("/produtos/{$this->produto->id}/movimentacoes", [
            'tipo' => 'saida', 'quantidade' => 10, 'motivo' => 'venda', 'valor_unitario' => '8',
        ]);

        $this->assertEquals(30.0, Movimentacao::firstOrFail()->lucro());
    }

    public function test_custo_invalido_mostra_erro_e_nao_altera(): void
    {
        $this->actingAs($this->usuario)
            ->put("/produtos/{$this->produto->id}/custo", ['custo' => 'cinco'])
            ->assertSessionHasErrorsIn('custo', ['custo' => 'O custo precisa ser um valor válido (ex: 10,50).']);

        $this->assertTrue($this->produto->fresh()->custo_pendente);
    }

    public function test_produto_sem_pendencia_nao_aceita_correcao(): void
    {
        app(InformarCusto::class)->executar($this->produto->id, 5);

        $this->actingAs($this->usuario)
            ->put("/produtos/{$this->produto->id}/custo", ['custo' => '1'])
            ->assertNotFound();

        $this->assertEquals(5.0, (float) $this->produto->fresh()->custo_medio);
    }

    public function test_outro_usuario_nao_informa_custo_do_produto(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '3', 'password' => 'senha12345']);

        $this->actingAs($outro)
            ->put("/produtos/{$this->produto->id}/custo", ['custo' => '1'])
            ->assertNotFound();
    }

    public function test_estoque_zerado_tira_a_pendencia(): void
    {
        $this->actingAs($this->usuario)->post("/produtos/{$this->produto->id}/movimentacoes", [
            'tipo' => 'saida', 'quantidade' => 10, 'motivo' => 'perda',
        ]);

        $this->assertFalse($this->produto->fresh()->custo_pendente);
    }
}
