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
            'categoria_id' => Categoria::where('nome', 'Material')->value('id'),
        ]);
    }

    private function enviar(string $mensagem)
    {
        return $this->actingAs($this->dono)->postJson('/assistente/mensagem', ['mensagem' => $mensagem]);
    }

    public function test_precisa_estar_logado(): void
    {
        $this->postJson('/assistente/mensagem', ['mensagem' => 'ajuda'])->assertUnauthorized();
        $this->postJson('/assistente/confirmar')->assertUnauthorized();
    }

    public function test_mensagem_so_propoe_e_o_confirmar_altera_o_estoque(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->enviar('entrada 5 areia a 6,50')->assertOk()->assertExactJson([
            'resposta' => 'Registrar a entrada de 5 un. de areia, a R$ 6,50 cada.',
            'erro' => false,
            'aguardaConfirmacao' => true,
            'alterouEstoque' => false,
        ]);
        $this->assertSame(10, $areia->fresh()->quantidade);

        $this->actingAs($this->dono)->postJson('/assistente/confirmar')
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

    public function test_cancelar_nao_altera_nada(): void
    {
        $areia = $this->produto($this->dono, 'Areia', 10);

        $this->enviar('excluir areia');
        $this->actingAs($this->dono)->postJson('/assistente/cancelar')->assertJson(['resposta' => 'Tudo bem, nada foi alterado.']);
        $this->actingAs($this->dono)->postJson('/assistente/confirmar')->assertJson(['erro' => true]);

        $this->assertNotNull($areia->fresh());
    }

    public function test_cadastro_e_exclusao_pelo_chat(): void
    {
        $this->enviar('cadastrar Brita, preço 12, custo 7,50, 8 unidades, categoria material')->assertJson(['erro' => false]);
        $this->actingAs($this->dono)->postJson('/assistente/confirmar')->assertJson(['resposta' => 'Brita cadastrado com 8 un.']);

        $brita = $this->dono->produtos()->where('nome', 'Brita')->firstOrFail();
        $this->assertSame(8, $brita->quantidade);
        $this->assertSame(Categoria::where('nome', 'Material')->value('id'), $brita->categoria_id);

        $this->enviar('excluir brita');
        $this->actingAs($this->dono)->postJson('/assistente/confirmar')->assertJson(['erro' => false]);
        $this->assertNull($brita->fresh());
    }

    public function test_saldo_insuficiente_volta_como_resposta_do_chat(): void
    {
        $this->produto($this->dono, 'Cimento', 2);

        $this->enviar('saida 5 cimento');

        $this->actingAs($this->dono)->postJson('/assistente/confirmar')
            ->assertOk()
            ->assertJson(['resposta' => 'Saldo insuficiente: há apenas 2 unidades.', 'erro' => true]);
    }

    public function test_nao_mexe_no_produto_de_outra_empresa(): void
    {
        $martelo = $this->produto($this->usuario('outro@teste.com'), 'Martelo', 6);

        $this->enviar('excluir martelo')->assertJson(['erro' => true, 'aguardaConfirmacao' => false]);
        $this->actingAs($this->dono)->postJson('/assistente/confirmar')->assertJson(['erro' => true]);

        $this->assertNotNull($martelo->fresh());
    }

    public function test_mensagem_vazia_e_recusada(): void
    {
        $this->enviar('')->assertUnprocessable()->assertJsonValidationErrors('mensagem');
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
