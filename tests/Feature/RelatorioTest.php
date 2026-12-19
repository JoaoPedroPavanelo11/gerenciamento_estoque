<?php

namespace Tests\Feature;

use App\Jobs\GerarRelatorioPdf;
use App\Models\Produto;
use App\Models\Relatorio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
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

    public function test_gerar_coloca_o_pdf_na_fila(): void
    {
        Queue::fake();

        $banana = $this->produto('Banana', 12);
        $arroz = $this->produto('Arroz', 3);

        $this->actingAs($this->usuario)
            ->withSession(['relatorio' => [$banana->id, $arroz->id]])
            ->from('/produtos/relatorio')
            ->post('/produtos/relatorio/pdf', [
                'nome_arquivo' => 'Estoque Cliente Maria',
                'cliente' => 'Maria',
                'observacao' => 'Valores sujeitos a alteração.',
            ])
            ->assertRedirect('/produtos/relatorio')
            ->assertSessionHas('msg');

        $relatorio = Relatorio::sole();

        $this->assertSame('estoque-cliente-maria', $relatorio->nome_arquivo);
        $this->assertSame('Relatório de Estoque', $relatorio->titulo);
        $this->assertSame([$banana->id, $arroz->id], $relatorio->itens);
        $this->assertSame(Relatorio::PENDENTE, $relatorio->status);

        Queue::assertPushed(GerarRelatorioPdf::class, fn (GerarRelatorioPdf $job) => $job->relatorio->is($relatorio));
    }

    public function test_job_salva_o_pdf_e_marca_como_pronto(): void
    {
        Storage::fake();

        $banana = $this->produto('Banana', 12);
        $relatorio = $this->usuario->relatorios()->create([
            'nome_arquivo' => 'estoque',
            'titulo' => 'Relatório de Estoque',
            'itens' => [$banana->id],
        ]);

        (new GerarRelatorioPdf($relatorio))->handle();

        $relatorio->refresh();

        $this->assertSame(Relatorio::PRONTO, $relatorio->status);
        Storage::assertExists($relatorio->caminho);
        $this->assertStringStartsWith('%PDF', Storage::get($relatorio->caminho));
    }

    public function test_job_que_falhou_marca_o_relatorio(): void
    {
        $relatorio = $this->usuario->relatorios()->create([
            'nome_arquivo' => 'estoque',
            'titulo' => 'Relatório de Estoque',
            'itens' => [],
        ]);

        (new GerarRelatorioPdf($relatorio))->failed(new \RuntimeException('DomPDF caiu'));

        $this->assertSame(Relatorio::FALHOU, $relatorio->refresh()->status);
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

    private function relatorioPronto(Usuario $dono): Relatorio
    {
        $relatorio = $dono->relatorios()->create([
            'nome_arquivo' => 'estoque-maria',
            'titulo' => 'Relatório de Estoque',
            'itens' => [1],
        ]);

        Storage::put("relatorios/{$relatorio->id}.pdf", '%PDF-teste');
        $relatorio->status = Relatorio::PRONTO;
        $relatorio->caminho = "relatorios/{$relatorio->id}.pdf";
        $relatorio->save();

        return $relatorio;
    }

    public function test_baixa_o_relatorio_pronto_com_o_nome_escolhido(): void
    {
        Storage::fake();
        $relatorio = $this->relatorioPronto($this->usuario);

        $resposta = $this->actingAs($this->usuario)->get("/produtos/relatorio/{$relatorio->id}/baixar");

        $resposta->assertOk();
        $this->assertStringContainsString('estoque-maria.pdf', $resposta->headers->get('content-disposition'));
    }

    public function test_nao_baixa_relatorio_de_outro_usuario(): void
    {
        Storage::fake();
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);
        $relatorio = $this->relatorioPronto($outro);

        $this->actingAs($this->usuario)
            ->get("/produtos/relatorio/{$relatorio->id}/baixar")
            ->assertNotFound();
    }

    public function test_relatorio_pendente_ainda_nao_baixa(): void
    {
        $relatorio = $this->usuario->relatorios()->create([
            'nome_arquivo' => 'estoque',
            'titulo' => 'Relatório de Estoque',
            'itens' => [1],
        ]);

        $this->actingAs($this->usuario)->get("/produtos/relatorio/{$relatorio->id}/baixar")->assertNotFound();
        $this->get("/produtos/relatorio/{$relatorio->id}/status")->assertExactJson(['status' => Relatorio::PENDENTE]);
    }

    public function test_tela_lista_os_relatorios_gerados(): void
    {
        Storage::fake();
        $this->relatorioPronto($this->usuario);

        $this->actingAs($this->usuario)->get('/produtos/relatorio')
            ->assertOk()
            ->assertSee('Relatórios gerados')
            ->assertSee('estoque-maria.pdf');
    }
}
