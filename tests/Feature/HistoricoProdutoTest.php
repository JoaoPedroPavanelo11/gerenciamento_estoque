<?php

namespace Tests\Feature;

use App\Models\HistoricoProduto;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricoProdutoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function criarCimento(): Produto
    {
        return $this->usuario->produtos()->create(['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento', 'descricao' => 'Saco 50kg', 'preco' => 39, 'quantidade' => 5]);
    }

    private function ultimoRegistro(): HistoricoProduto
    {
        return HistoricoProduto::orderByDesc('id')->firstOrFail();
    }

    public function test_cadastro_gera_registro_com_as_especificacoes(): void
    {
        $this->actingAs($this->usuario)
            ->post('/produtos', ['categoria_id' => $this->categoriaId(), 'nome' => 'Areia', 'descricao' => 'Metro', 'preco' => '120,50', 'quantidade' => 8, 'custo_unitario' => '90,00']);

        $registro = $this->ultimoRegistro();

        $this->assertSame('cadastrado', $registro->acao);
        $this->assertSame('Areia', $registro->produto_nome);
        $this->assertSame($this->usuario->id, $registro->usuario_id);
        $this->assertNull($registro->antes);
        $this->assertSame(['nome' => 'Areia', 'categoria_id' => $this->categoriaId(), 'preco' => '120.50', 'custo_medio' => '90.0000', 'quantidade' => 8, 'estoque_minimo' => 10, 'descricao' => 'Metro', 'fornecedor_id' => null], $registro->depois);
    }

    public function test_edicao_registra_so_os_campos_que_mudaram_com_antes_e_depois(): void
    {
        $cimento = $this->criarCimento();

        $this->actingAs($this->usuario)
            ->put("/produtos/{$cimento->id}", ['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento', 'descricao' => 'Saco 40kg', 'preco' => '42,50']);

        $registro = $this->ultimoRegistro();

        $this->assertSame('editado', $registro->acao);
        $this->assertSame($cimento->id, $registro->produto_id);
        $this->assertSame(['descricao' => 'Saco 50kg', 'preco' => '39.00'], $registro->antes);
        $this->assertSame(['descricao' => 'Saco 40kg', 'preco' => '42.50'], $registro->depois);
    }

    public function test_salvar_edicao_sem_mudar_nada_nao_gera_registro(): void
    {
        $cimento = $this->criarCimento();

        $this->actingAs($this->usuario)
            ->put("/produtos/{$cimento->id}", ['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento', 'descricao' => 'Saco 50kg', 'preco' => '39,00']);

        $this->assertSame(0, HistoricoProduto::where('acao', 'editado')->count());
    }

    public function test_exclusao_registra_como_o_produto_estava(): void
    {
        $cimento = $this->criarCimento();

        $this->actingAs($this->usuario)->delete("/produtos/{$cimento->id}");

        $registro = $this->ultimoRegistro();

        $this->assertSame('excluido', $registro->acao);
        $this->assertSame('Cimento', $registro->produto_nome);
        $this->assertSame(['nome' => 'Cimento', 'categoria_id' => $this->categoriaId(), 'preco' => '39.00', 'custo_medio' => '0.0000', 'quantidade' => 5, 'estoque_minimo' => 10, 'descricao' => 'Saco 50kg', 'fornecedor_id' => null], $registro->antes);
        $this->assertNull($registro->depois);

        // O historico do produto continua existindo depois que ele saiu da tabela produtos
        $this->assertSame(2, HistoricoProduto::where('produto_id', $cimento->id)->count());
    }

    public function test_troca_de_categoria_aparece_com_o_nome_da_categoria(): void
    {
        $cimento = $this->criarCimento();
        $cimento->update(['categoria_id' => $this->categoriaId('material')]);

        $this->actingAs($this->usuario)->get('/produtos/historico')
            ->assertOk()
            ->assertSeeInOrder(['Editado', 'Cimento', 'Categoria', 'Outros', 'Material']);
    }

    public function test_pagina_mostra_o_historico_com_comparativo_mais_recente_primeiro(): void
    {
        $cimento = $this->criarCimento();
        $cimento->update(['preco' => 42.5]);

        $this->actingAs($this->usuario)->get('/produtos/historico')
            ->assertOk()
            ->assertSeeInOrder(['Editado', 'Cimento', 'Preço', 'R$ 39,00', 'R$ 42,50', 'Cadastrado', 'Cimento', 'Saco 50kg']);
    }

    public function test_mostra_dia_e_hora_no_horario_de_brasilia(): void
    {
        // 15:30 em UTC (horario gravado no banco) = 12:30 em Brasilia
        $this->travelTo(now('UTC')->setDate(2026, 12, 9)->setTime(15, 30));
        $this->criarCimento();

        $this->actingAs($this->usuario)->get('/produtos/historico')->assertSee('09/12/2026 às 12:30');
    }

    public function test_nao_mostra_historico_de_outro_usuario_nem_para_quem_tem_a_chave(): void
    {
        $this->criarCimento();
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);

        // Mesmo com a chave liberada na sessão, /produtos/historico so mostra o historico do proprio usuario
        $this->actingAs($outro)
            ->withSession(['acessos' => [$this->usuario->id => $this->usuario->chave_acesso]])
            ->get('/produtos/historico')
            ->assertOk()
            ->assertDontSee('Cimento')
            ->assertSee('Nenhuma ação registrada ainda.');
    }

    public function test_produto_sem_dono_nao_gera_registro(): void
    {
        Produto::create(['nome' => 'Avulso', 'preco' => 1, 'quantidade' => 1]);

        $this->assertSame(0, HistoricoProduto::count());
    }

    public function test_menu_tem_a_aba_historico(): void
    {
        $this->actingAs($this->usuario)->get('/produtos')->assertSee('href="/produtos/historico"', false);
    }

    public function test_visitante_nao_acessa_o_historico(): void
    {
        $this->get('/produtos/historico')->assertRedirect('/login');
    }
}
