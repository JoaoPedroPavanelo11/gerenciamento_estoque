<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CadastroProdutoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function dados(array $extra = []): array
    {
        return array_merge(['nome' => 'Arroz', 'preco' => '25.90', 'quantidade' => 5], $extra);
    }

    public function test_tela_de_cadastro_abre_com_os_dois_botoes(): void
    {
        $this->actingAs($this->usuario)->get('/produtos/create')
            ->assertOk()
            ->assertSee('Novo produto')
            ->assertSee('value="salvar"', false)
            ->assertSee('value="salvar_e_novo"', false);
    }

    public function test_botao_salvar_volta_para_a_lista(): void
    {
        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dados(['acao' => 'salvar']))
            ->assertRedirect('/produtos')
            ->assertSessionHas('msg', 'Produto cadastrado com sucesso!');

        $this->assertDatabaseHas('produtos', ['nome' => 'Arroz', 'usuario_id' => $this->usuario->id]);
    }

    public function test_sem_acao_tambem_volta_para_a_lista(): void
    {
        // Quando o formulario e enviado sem clicar em nenhum botao especifico
        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dados())
            ->assertRedirect('/produtos');
    }

    public function test_salvar_e_cadastrar_outro_continua_no_formulario(): void
    {
        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dados(['acao' => 'salvar_e_novo']))
            ->assertRedirect('/produtos/create')
            ->assertSessionHas('msg', '"Arroz" cadastrado! Cadastre o próximo.');

        $this->assertDatabaseHas('produtos', ['nome' => 'Arroz']);
    }

    public function test_dados_invalidos_voltam_com_erros_e_nao_salvam(): void
    {
        $this->actingAs($this->usuario)
            ->from('/produtos/create')
            ->post('/produtos', ['nome' => '', 'preco' => '-1', 'quantidade' => 'abc'])
            ->assertRedirect('/produtos/create')
            ->assertSessionHasErrors(['nome', 'preco', 'quantidade']);

        $this->assertDatabaseCount('produtos', 0);
    }

    public function test_preco_no_formato_brasileiro_e_convertido(): void
    {
        $casos = [
            '1.500,90' => 1500.90,
            '10,5' => 10.50,
            '10,00' => 10.00,
            '1.500' => 1500.00,
            '10' => 10.00,
            '10.5' => 10.50,
        ];

        foreach ($casos as $digitado => $esperado) {
            $this->actingAs($this->usuario)
                ->post('/produtos', $this->dados(['nome' => "Produto {$digitado}", 'preco' => $digitado]))
                ->assertSessionHasNoErrors();

            $salvo = $this->usuario->produtos()->where('nome', "Produto {$digitado}")->value('preco');
            $this->assertEquals($esperado, (float) $salvo, "Digitado: {$digitado}");
        }
    }

    public function test_preco_invalido_mostra_erro(): void
    {
        $this->actingAs($this->usuario)
            ->post('/produtos', $this->dados(['preco' => 'dez reais']))
            ->assertSessionHasErrors(['preco' => 'O preço precisa ser um valor válido (ex: 10,50).']);
    }

    public function test_visitante_nao_acessa_o_cadastro(): void
    {
        $this->get('/produtos/create')->assertRedirect('/login');
    }
}
