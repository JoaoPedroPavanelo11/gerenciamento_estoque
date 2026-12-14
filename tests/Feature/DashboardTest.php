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

    public function test_grafico_recebe_as_tres_fatias_com_as_quantidades(): void
    {
        $this->dono->produtos()->create(['nome' => 'Prego', 'preco' => 1, 'quantidade' => 0]);

        $html = $this->actingAs($this->dono)->get('/produtos')->assertSee('id="grafico-situacao"', false)->getContent();

        preg_match('/data-fatias="([^"]+)"/', $html, $encontrado);
        $fatias = json_decode(html_entity_decode($encontrado[1]), true);

        $this->assertSame(['em_estoque', 'baixo', 'esgotado'], array_column($fatias, 'situacao'));
        $this->assertSame([1, 1, 1], array_column($fatias, 'quantidade'));
        $this->assertStringContainsString('situacao%5B0%5D=baixo', $fatias[1]['url']);
    }

    public function test_legenda_do_grafico_filtra_a_lista(): void
    {
        $resposta = $this->actingAs($this->dono)->get('/produtos?situacao[]=baixo');

        $resposta->assertSee('Clique numa fatia para filtrar a lista.')
            ->assertViewHas('produtos', fn ($produtos) => $produtos->pluck('nome')->all() === ['Parafuso']);
    }

    public function test_estoque_vazio_mostra_aviso_no_lugar_do_grafico(): void
    {
        $novo = Usuario::create(['nome' => 'Nova', 'email' => 'nova@teste.com', 'telefone' => '3', 'password' => 'senha12345']);

        $this->actingAs($novo)->get('/produtos')
            ->assertSee('Cadastre produtos para ver o gráfico.')
            ->assertDontSee('id="grafico-situacao"', false);
    }

    public function test_menu_mostra_dashboard(): void
    {
        $this->actingAs($this->dono)->get('/produtos')
            ->assertSee('>Dashboard</a>', false);
    }

    public function test_retangulos_das_categorias_filtram_a_lista(): void
    {
        $this->dono->produtos()->where('nome', 'Martelo')->update(['categoria_id' => $this->categoriaId('ferramentas')]);

        $this->actingAs($this->dono)->get('/produtos')
            ->assertSee('Produtos por categoria')
            ->assertSee('categoria%5B0%5D=ferramentas#produtos', false)
            ->assertSee('categoria%5B0%5D=sem-categoria#produtos', false);
    }

    public function test_visitante_tambem_ve_as_categorias(): void
    {
        $this->abrirComoVisitante()->assertSee('Produtos por categoria');
    }

    public function test_estoque_vazio_nao_mostra_as_categorias(): void
    {
        $novo = Usuario::create(['nome' => 'Nova', 'email' => 'nova@teste.com', 'telefone' => '3', 'password' => 'senha12345']);

        $this->actingAs($novo)->get('/produtos')->assertDontSee('Produtos por categoria');
    }
}
