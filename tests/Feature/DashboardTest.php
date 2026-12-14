<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\ResumoEstoque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $dono;

    private Usuario $visitante;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dono = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $this->visitante = Usuario::create(['nome' => 'Cliente', 'email' => 'cliente@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        $this->dono->produtos()->create(['nome' => 'Parafuso', 'preco' => 1, 'quantidade' => 3]);
        $this->dono->produtos()->create(['nome' => 'Martelo', 'preco' => 40, 'quantidade' => 25]);
        $this->visitante->produtos()->create(['nome' => 'Produto do visitante', 'preco' => 5, 'quantidade' => 2]);
    }

    private function abrirComoVisitante()
    {
        return $this->actingAs($this->visitante)
            ->withSession(['acessos' => [$this->dono->id => $this->dono->chave_acesso]])
            ->get("/empresas/{$this->dono->id}/produtos");
    }

    public function test_dono_ve_o_dashboard_e_a_lista_na_mesma_tela(): void
    {
        $this->actingAs($this->dono)->get('/produtos')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Estoque total')
            ->assertSee('28 unidades no total')
            ->assertSee('Estoque baixo')
            ->assertSee('Parafuso')
            ->assertSee('2 produtos cadastrados');
    }

    public function test_dashboard_mostra_o_estoque_inteiro_mesmo_com_filtro_na_lista(): void
    {
        $this->actingAs($this->dono)->get('/produtos?busca=martelo')
            ->assertViewHas('resumo', fn (ResumoEstoque $resumo) => $resumo->totalProdutos === 2)
            ->assertViewHas('produtos', fn ($produtos) => $produtos->count() === 1);
    }

    public function test_dono_tem_atalho_para_movimentar_o_produto_acabando(): void
    {
        $parafuso = $this->dono->produtos()->where('nome', 'Parafuso')->firstOrFail();

        $this->actingAs($this->dono)->get('/produtos')
            ->assertSee("/produtos/{$parafuso->id}/movimentacoes");
    }

    public function test_visitante_ve_o_dashboard_da_empresa_visitada(): void
    {
        $this->abrirComoVisitante()
            ->assertOk()
            ->assertSee('Estoque total')
            ->assertViewHas('resumo', fn (ResumoEstoque $resumo) => $resumo->totalProdutos === 2 && $resumo->totalUnidades === 28);
    }

    public function test_visitante_nao_ve_atalho_de_movimentar(): void
    {
        $this->abrirComoVisitante()
            ->assertSee('Parafuso')
            ->assertDontSee('/movimentacoes');
    }

    public function test_entradas_e_saidas_aparecem_por_periodo(): void
    {
        $this->travelTo('2026-12-16 13:00:00');
        $martelo = $this->dono->produtos()->where('nome', 'Martelo')->firstOrFail();

        $this->actingAs($this->dono)->post("/produtos/{$martelo->id}/movimentacoes", ['tipo' => 'entrada', 'quantidade' => 1234, 'motivo' => 'compra']);
        $this->actingAs($this->dono)->post("/produtos/{$martelo->id}/movimentacoes", ['tipo' => 'saida', 'quantidade' => 7, 'motivo' => 'venda']);

        $this->actingAs($this->dono)->get('/produtos')
            ->assertSeeInOrder(['Entradas', 'Hoje', '1.234', 'Semana', '1.234', 'Mês', '1.234'])
            ->assertSeeInOrder(['Saídas', 'Hoje', '7', 'Semana', '7', 'Mês', '7']);
    }

    public function test_menu_mostra_dashboard(): void
    {
        $this->actingAs($this->dono)->get('/produtos')
            ->assertSee('>Dashboard</a>', false);
    }
}
