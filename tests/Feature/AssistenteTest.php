<?php

namespace Tests\Feature;

use App\Assistente\Aplicacao\ConfirmarComando;
use App\Models\Categoria;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistenteTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $dono;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dono = $this->usuario('dono@teste.com');
    }

    private function usuario(string $email): Usuario
    {
        return Usuario::create(['nome' => 'Loja', 'email' => $email, 'telefone' => '11999999999', 'password' => 'senha12345']);
    }

    private function produto(Usuario $usuario, string $nome, int $quantidade): Produto
    {
        return $usuario->produtos()->create([
            'nome' => $nome,
            'preco' => 10,
            'quantidade' => $quantidade,
            'categoria_id' => $this->material(),
        ]);
    }

    private function material(): int
    {
        return Categoria::where('nome', 'Material')->value('id');
    }

    private function propor(array $dados)
    {
        return $this->actingAs($this->dono)->postJson('/assistente/propor', $dados);
    }

    private function confirmar()
    {
        return $this->actingAs($this->dono)->postJson('/assistente/confirmar');
    }

    public function test_precisa_estar_logado(): void
    {
        $this->getJson('/assistente/opcoes')->assertUnauthorized();
        $this->postJson('/assistente/propor', ['acao' => 'exclusao', 'produto_id' => 1])->assertUnauthorized();
        $this->postJson('/assistente/confirmar')->assertUnauthorized();
    }

    public function test_opcoes_trazem_os_produtos_do_usuario_e_as_categorias(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);
        $this->produto($this->usuario('outro@teste.com'), 'Martelo', 6);

        $resposta = $this->actingAs($this->dono)->getJson('/assistente/opcoes')->assertOk();

        $this->assertEquals(
            [['id' => $areia->id, 'nome' => 'Areia', 'quantidade' => 10, 'preco' => 10, 'custoMedio' => 0, 'categoriaId' => $this->material(), 'descricao' => null]],
            $resposta->json('produtos'),
        );
        $this->assertContains(['id' => $this->material(), 'nome' => 'Material'], $resposta->json('categorias'));
    }

    public function test_propor_so_mostra_e_o_confirmar_altera_o_estoque(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->propor(['acao' => 'entrada', 'produto_id' => $areia->id, 'quantidade' => 5, 'valor' => 6.5])
            ->assertOk()
            ->assertExactJson([
                'resposta' => 'Registrar a entrada de 5 un. de Areia, a R$ 6,50 cada.',
                'erro' => false,
                'aguardaConfirmacao' => true,
                'alterouEstoque' => false,
            ]);
        $this->assertSame(10, $areia->fresh()->quantidade);

        $this->confirmar()
            ->assertOk()
            ->assertJson(['resposta' => 'Entrada registrada. Agora há 15 un. de Areia.', 'alterouEstoque' => true]);

        $this->assertSame(15, $areia->fresh()->quantidade);
        $this->assertDatabaseHas('movimentacoes', [
            'produto_id' => $areia->id,
            'tipo' => Movimentacao::ENTRADA,
            'quantidade' => 5,
            'observacao' => ConfirmarComando::OBSERVACAO,
        ]);
    }

    public function test_entrada_sem_valor_usa_o_custo_medio(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->propor(['acao' => 'entrada', 'produto_id' => $areia->id, 'quantidade' => 5, 'valor' => null])
            ->assertJson(['resposta' => 'Registrar a entrada de 5 un. de Areia, pelo custo médio atual.']);
    }

    public function test_cancelar_nao_altera_nada(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->propor(['acao' => 'exclusao', 'produto_id' => $areia->id]);
        $this->actingAs($this->dono)->postJson('/assistente/cancelar')->assertJson(['resposta' => 'Tudo bem, nada foi alterado.']);
        $this->confirmar()->assertJson(['erro' => true]);

        $this->assertNotNull($areia->fresh());
    }

    public function test_cadastro_e_exclusao(): void
    {
        $this->propor(['acao' => 'cadastro', 'nome' => 'Brita', 'quantidade' => 8, 'preco' => 12, 'custo' => 7.5, 'categoria_id' => $this->material()])
            ->assertJson(['resposta' => 'Cadastrar o produto Brita: preço R$ 12,00, custo R$ 7,50, 8 un., categoria Material.']);
        $this->confirmar()->assertJson(['resposta' => 'Brita cadastrado com 8 un.']);

        $brita = $this->dono->produtos()->where('nome', 'Brita')->firstOrFail();
        $this->assertSame(8, $brita->quantidade);
        $this->assertSame($this->material(), $brita->categoria_id);

        $this->propor(['acao' => 'exclusao', 'produto_id' => $brita->id]);
        $this->confirmar()->assertJson(['erro' => false]);
        $this->assertNull($brita->fresh());
    }

    public function test_ajuste(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->propor(['acao' => 'ajuste', 'produto_id' => $areia->id, 'quantidade' => 0]);
        $this->confirmar()->assertJson(['resposta' => 'Estoque ajustado. Agora há 0 un. de Areia.']);

        $this->assertSame(0, $areia->fresh()->quantidade);
    }

    public function test_edicao(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);
        $ferramentas = Categoria::where('nome', 'Ferramentas')->value('id');

        $this->propor(['acao' => 'edicao', 'produto_id' => $areia->id, 'nome' => 'Areia fina', 'preco' => 11.5, 'categoria_id' => $ferramentas, 'descricao' => 'Saco de 20 kg'])
            ->assertJson(['resposta' => 'Editar o produto Areia: nome Areia fina, preço R$ 11,50, categoria Ferramentas.']);
        $this->confirmar()->assertJson(['resposta' => 'Areia fina foi atualizado.', 'erro' => false]);

        $areia->refresh();
        $this->assertSame('Areia fina', $areia->nome);
        $this->assertSame('11.50', $areia->preco);
        $this->assertSame($ferramentas, $areia->categoria_id);
        $this->assertSame('Saco de 20 kg', $areia->descricao);
        $this->assertSame(10, $areia->quantidade);
    }

    public function test_saldo_insuficiente_volta_como_resposta_do_assistente(): void
    {
        $cimento = $this->produto($this->dono, 'Cimento', 2);

        $this->propor(['acao' => 'saida', 'produto_id' => $cimento->id, 'quantidade' => 5]);

        $this->confirmar()
            ->assertOk()
            ->assertJson(['resposta' => 'Saldo insuficiente: há apenas 2 unidades.', 'erro' => true]);
    }

    public function test_nao_mexe_no_produto_de_outra_empresa(): void
    {
        $martelo = $this->produto($this->usuario('outro@teste.com'), 'Martelo', 6);

        $this->propor(['acao' => 'exclusao', 'produto_id' => $martelo->id])->assertJson(['erro' => true, 'aguardaConfirmacao' => false]);
        $this->confirmar()->assertJson(['erro' => true]);

        $this->assertNotNull($martelo->fresh());
    }

    public function test_acao_desconhecida_e_recusada(): void
    {
        $this->propor(['acao' => 'vender tudo'])->assertUnprocessable()->assertJsonValidationErrors('acao');
    }

    public function test_cada_acao_pede_os_seus_campos(): void
    {
        $this->propor(['acao' => 'entrada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['produto_id', 'quantidade'])
            ->assertJsonMissingValidationErrors(['nome', 'preco', 'custo', 'categoria_id']);

        $this->propor(['acao' => 'cadastro'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nome', 'quantidade', 'preco', 'custo', 'categoria_id'])
            ->assertJsonMissingValidationErrors('produto_id');

        $this->propor(['acao' => 'edicao'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['produto_id', 'nome', 'preco', 'categoria_id'])
            ->assertJsonMissingValidationErrors(['quantidade', 'custo', 'descricao']);

        $this->propor(['acao' => 'exclusao'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('produto_id')
            ->assertJsonMissingValidationErrors('quantidade');
    }

    public function test_entrada_e_saida_precisam_de_pelo_menos_uma_unidade(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->propor(['acao' => 'saida', 'produto_id' => $areia->id, 'quantidade' => 0])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantidade' => 'A quantidade precisa ser maior que zero.']);

        $this->propor(['acao' => 'cadastro', 'nome' => 'Brita', 'quantidade' => 0, 'preco' => 12, 'custo' => 7.5, 'categoria_id' => $this->material()])
            ->assertOk();
    }

    public function test_valor_negativo_e_recusado(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->propor(['acao' => 'entrada', 'produto_id' => $areia->id, 'quantidade' => 1, 'valor' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['valor' => 'O valor não pode ser negativo.']);
    }

    public function test_painel_aparece_so_no_proprio_estoque(): void
    {
        $outro = $this->usuario('outro@teste.com');

        $this->actingAs($this->dono)->get('/produtos')->assertSee('id="assistente"', false);
        $this->actingAs($this->dono)
            ->withSession(['acessos' => [$outro->id => $outro->chave_acesso]])
            ->get("/empresas/{$outro->id}/produtos")
            ->assertDontSee('id="assistente"', false);
    }
}
