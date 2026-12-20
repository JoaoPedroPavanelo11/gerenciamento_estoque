<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FornecedorTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function outroUsuario(): Usuario
    {
        return Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);
    }

    public function test_cadastra_fornecedor_e_guarda_o_cnpj_so_com_numeros(): void
    {
        $this->actingAs($this->usuario)
            ->post('/fornecedores', ['nome' => 'Depósito São José', 'cnpj' => '12.345.678/0001-90', 'email' => 'vendas@saojose.com'])
            ->assertRedirect('/fornecedores')
            ->assertSessionHas('msg');

        $fornecedor = $this->usuario->fornecedores()->sole();

        $this->assertSame('12345678000190', $fornecedor->cnpj);
        $this->assertSame('12.345.678/0001-90', $fornecedor->cnpjFormatado());
    }

    public function test_lista_mostra_so_os_fornecedores_do_usuario(): void
    {
        $this->usuario->fornecedores()->create(['nome' => 'Depósito São José']);
        $this->outroUsuario()->fornecedores()->create(['nome' => 'Casa do Construtor']);

        $this->actingAs($this->usuario)->get('/fornecedores')
            ->assertOk()
            ->assertSee('Depósito São José')
            ->assertDontSee('Casa do Construtor');
    }

    public function test_validacoes_do_formulario(): void
    {
        $this->actingAs($this->usuario)
            ->post('/fornecedores', ['nome' => '', 'cnpj' => '123', 'email' => 'nao-e-email'])
            ->assertSessionHasErrors(['nome', 'cnpj', 'email']);

        $this->assertSame(0, Fornecedor::count());
    }

    public function test_nao_repete_o_nome_no_mesmo_estoque(): void
    {
        $this->usuario->fornecedores()->create(['nome' => 'Depósito São José']);

        $this->actingAs($this->usuario)
            ->post('/fornecedores', ['nome' => 'Depósito São José'])
            ->assertSessionHasErrors('nome');
    }

    public function test_outra_empresa_pode_ter_fornecedor_com_o_mesmo_nome(): void
    {
        $this->outroUsuario()->fornecedores()->create(['nome' => 'Depósito São José']);

        $this->actingAs($this->usuario)
            ->post('/fornecedores', ['nome' => 'Depósito São José'])
            ->assertSessionHasNoErrors();
    }

    public function test_edita_o_fornecedor_mantendo_o_mesmo_nome(): void
    {
        $fornecedor = $this->usuario->fornecedores()->create(['nome' => 'Depósito São José']);

        $this->actingAs($this->usuario)
            ->put("/fornecedores/{$fornecedor->id}", ['nome' => 'Depósito São José', 'telefone' => '(14) 99999-0000'])
            ->assertRedirect('/fornecedores');

        $this->assertSame('(14) 99999-0000', $fornecedor->refresh()->telefone);
    }

    public function test_exclui_o_fornecedor(): void
    {
        $fornecedor = $this->usuario->fornecedores()->create(['nome' => 'Depósito São José']);

        $this->actingAs($this->usuario)->delete("/fornecedores/{$fornecedor->id}")->assertRedirect('/fornecedores');

        $this->assertModelMissing($fornecedor);
    }

    public function test_nao_mexe_no_fornecedor_de_outro_usuario(): void
    {
        $fornecedor = $this->outroUsuario()->fornecedores()->create(['nome' => 'Casa do Construtor']);

        $this->actingAs($this->usuario)->get("/fornecedores/{$fornecedor->id}/edit")->assertNotFound();
        $this->put("/fornecedores/{$fornecedor->id}", ['nome' => 'Trocado'])->assertNotFound();
        $this->delete("/fornecedores/{$fornecedor->id}")->assertNotFound();

        $this->assertSame('Casa do Construtor', $fornecedor->refresh()->nome);
    }

    private function dadosDoProduto(array $extra = []): array
    {
        return array_merge(['categoria_id' => $this->categoriaId(), 'nome' => 'Cimento', 'preco' => '39,90', 'quantidade' => 10, 'custo_unitario' => '30', 'estoque_minimo' => 5], $extra);
    }

    public function test_produto_e_cadastrado_com_o_fornecedor(): void
    {
        $fornecedor = $this->usuario->fornecedores()->create(['nome' => 'Depósito São José']);

        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dadosDoProduto(['fornecedor_id' => $fornecedor->id]))
            ->assertRedirect('/produtos');

        $this->assertSame($fornecedor->id, $this->usuario->produtos()->sole()->fornecedor_id);

        $this->get('/produtos')->assertSee('Fornecedor: Depósito São José');
        $this->get('/fornecedores')->assertSee('1 produto');
    }

    public function test_produto_nao_aceita_fornecedor_de_outro_usuario(): void
    {
        $doOutro = $this->outroUsuario()->fornecedores()->create(['nome' => 'Casa do Construtor']);

        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dadosDoProduto(['fornecedor_id' => $doOutro->id]))
            ->assertSessionHasErrors('fornecedor_id');

        $this->assertSame(0, $this->usuario->produtos()->count());
    }

    public function test_edicao_tira_o_fornecedor_do_produto(): void
    {
        $fornecedor = $this->usuario->fornecedores()->create(['nome' => 'Depósito São José']);
        $this->actingAs($this->usuario)->post('/produtos', $this->dadosDoProduto(['fornecedor_id' => $fornecedor->id]));
        $produto = $this->usuario->produtos()->sole();

        $this->put("/produtos/{$produto->id}", $this->dadosDoProduto(['fornecedor_id' => '']))->assertRedirect('/produtos');

        $this->assertNull($produto->refresh()->fornecedor_id);
    }

    public function test_excluir_o_fornecedor_mantem_os_produtos(): void
    {
        $fornecedor = $this->usuario->fornecedores()->create(['nome' => 'Depósito São José']);
        $this->actingAs($this->usuario)->post('/produtos', $this->dadosDoProduto(['fornecedor_id' => $fornecedor->id]));

        $this->delete("/fornecedores/{$fornecedor->id}");

        $produto = $this->usuario->produtos()->sole();
        $this->assertSame('Cimento', $produto->nome);
        $this->assertNull($produto->fornecedor_id);
    }
}
