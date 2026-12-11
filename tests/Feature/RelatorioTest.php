<?php

namespace Tests\Feature;

use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelatorioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function produto(string $nome, int $quantidade, ?Usuario $dono = null): Produto
    {
        return ($dono ?? $this->usuario)->produtos()->create([
            'nome' => $nome,
            'preco' => 10,
            'quantidade' => $quantidade,
        ]);
    }

    public function test_tela_lista_so_produtos_com_estoque(): void
    {
        $this->produto('Banana', 12);
        $this->produto('Maçã', 0);

        $this->actingAs($this->usuario)->get('/produtos/relatorio')
            ->assertOk()
            ->assertSee('Banana')
            ->assertDontSee('Maçã');
    }

    public function test_adicionar_coloca_o_produto_no_relatorio(): void
    {
        $banana = $this->produto('Banana', 12);

        $this->actingAs($this->usuario)
            ->from('/produtos/relatorio')
            ->post("/produtos/relatorio/{$banana->id}")
            ->assertRedirect('/produtos/relatorio')
            ->assertSessionHas('relatorio', [$banana->id]);
    }

    public function test_nao_adiciona_o_mesmo_produto_duas_vezes(): void
    {
        $banana = $this->produto('Banana', 12);

        $this->actingAs($this->usuario)->post("/produtos/relatorio/{$banana->id}");

        $this->post("/produtos/relatorio/{$banana->id}")
            ->assertSessionHasErrors('relatorio')
            ->assertSessionHas('relatorio', [$banana->id]);
    }

    public function test_nao_adiciona_produto_sem_estoque(): void
    {
        $maca = $this->produto('Maçã', 0);

        $this->actingAs($this->usuario)
            ->post("/produtos/relatorio/{$maca->id}")
            ->assertSessionHasErrors('relatorio')
            ->assertSessionMissing('relatorio');
    }

    public function test_nao_adiciona_produto_de_outro_usuario(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);
        $produtoDoOutro = $this->produto('Banana', 5, $outro);

        $this->actingAs($this->usuario)
            ->post("/produtos/relatorio/{$produtoDoOutro->id}")
            ->assertNotFound();
    }

    public function test_remover_e_limpar(): void
    {
        $banana = $this->produto('Banana', 12);
        $arroz = $this->produto('Arroz', 3);

        $this->actingAs($this->usuario)
            ->withSession(['relatorio' => [$banana->id, $arroz->id]])
            ->delete("/produtos/relatorio/{$banana->id}")
            ->assertSessionHas('relatorio', [$arroz->id]);

        $this->delete('/produtos/relatorio')->assertSessionMissing('relatorio');
    }

    public function test_gerar_sem_produtos_da_erro(): void
    {
        $this->actingAs($this->usuario)
            ->post('/produtos/relatorio/pdf')
            ->assertSessionHasErrors('relatorio');
    }

    public function test_gerar_baixa_o_pdf_com_o_nome_escolhido(): void
    {
        $banana = $this->produto('Banana', 12);
        $arroz = $this->produto('Arroz', 3);

        $resposta = $this->actingAs($this->usuario)
            ->withSession(['relatorio' => [$banana->id, $arroz->id]])
            ->post('/produtos/relatorio/pdf', [
                'nome_arquivo' => 'Estoque Cliente Maria',
                'cliente' => 'Maria',
                'observacao' => 'Valores sujeitos a alteração.',
            ]);

        $resposta->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('estoque-cliente-maria.pdf', $resposta->headers->get('content-disposition'));
    }

    public function test_pdf_ignora_produto_excluido_depois_de_adicionado(): void
    {
        $banana = $this->produto('Banana', 12);
        $arroz = $this->produto('Arroz', 3);
        $arroz->delete();

        $this->actingAs($this->usuario)
            ->withSession(['relatorio' => [$banana->id, $arroz->id]])
            ->get('/produtos/relatorio')
            ->assertViewHas('selecionados', fn ($selecionados) => $selecionados->pluck('id')->all() === [$banana->id])
            ->assertViewHas('totalUnidades', 12);
    }
}
