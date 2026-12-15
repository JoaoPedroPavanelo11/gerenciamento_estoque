<?php

namespace Tests\Feature;

use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovimentacaoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    private Produto $produto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);

        // Cadastro pela rota: já gera a movimentação de estoque inicial
        $this->actingAs($this->usuario)->post('/produtos', ['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento', 'preco' => '40', 'quantidade' => 10, 'custo_unitario' => '25']);
        $this->produto = Produto::firstOrFail();
    }

    private function url(): string
    {
        return "/produtos/{$this->produto->id}/movimentacoes";
    }

    public function test_cadastro_gera_estoque_inicial(): void
    {
        $mov = Movimentacao::firstOrFail();

        $this->assertSame('estoque_inicial', $mov->motivo);
        $this->assertSame(10, $mov->saldo_posterior);
        $this->assertSame(10, $this->produto->fresh()->quantidade);
    }

    public function test_tela_mostra_saldo_e_extrato(): void
    {
        $this->get($this->url())
            ->assertOk()
            ->assertSee('Cimento')
            ->assertSee('Estoque inicial')
            ->assertSee('Nova movimentação');
    }

    public function test_entrada_pelo_formulario_com_custo_em_reais(): void
    {
        $this->post($this->url(), ['tipo' => 'entrada', 'quantidade' => 5, 'motivo' => 'compra', 'custo_unitario' => '1.200,50'])
            ->assertRedirect($this->url())
            ->assertSessionHas('msg');

        $mov = Movimentacao::latest('id')->first();
        $this->assertSame(15, $this->produto->fresh()->quantidade);
        $this->assertEquals(1200.50, (float) $mov->custo_unitario);
    }

    public function test_saida_de_venda_com_valor(): void
    {
        $this->post($this->url(), ['tipo' => 'saida', 'quantidade' => 4, 'motivo' => 'venda', 'valor_unitario' => '55,00'])
            ->assertRedirect($this->url());

        $this->assertSame(6, $this->produto->fresh()->quantidade);
        $this->assertEquals(55.0, (float) Movimentacao::latest('id')->first()->valor_unitario);
    }

    public function test_saida_maior_que_o_saldo_volta_com_erro(): void
    {
        $this->from($this->url())
            ->post($this->url(), ['tipo' => 'saida', 'quantidade' => 50, 'motivo' => 'venda'])
            ->assertRedirect($this->url())
            ->assertSessionHasErrors(['quantidade' => 'Saldo insuficiente: há apenas 10 unidades.']);

        $this->assertSame(10, $this->produto->fresh()->quantidade);
    }

    public function test_ajuste_pelo_total_contado(): void
    {
        $this->post($this->url(), ['tipo' => 'ajuste', 'quantidade' => 7])
            ->assertRedirect($this->url());

        $mov = Movimentacao::latest('id')->first();
        $this->assertSame(7, $this->produto->fresh()->quantidade);
        $this->assertSame('ajuste', $mov->motivo);
        $this->assertSame(3, $mov->quantidade);
    }

    public function test_motivo_do_sistema_nao_pode_ser_escolhido(): void
    {
        $this->post($this->url(), ['tipo' => 'entrada', 'quantidade' => 5, 'motivo' => 'estoque_inicial'])
            ->assertSessionHasErrors('motivo');

        $this->post($this->url(), ['tipo' => 'saida', 'quantidade' => 1, 'motivo' => 'compra'])
            ->assertSessionHasErrors('motivo');
    }

    public function test_produto_de_outro_usuario_da_404(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->actingAs($outro)->get($this->url())->assertNotFound();
        $this->actingAs($outro)->post($this->url(), ['tipo' => 'saida', 'quantidade' => 10, 'motivo' => 'venda'])->assertNotFound();

        $this->assertSame(10, $this->produto->fresh()->quantidade);
    }
}
