<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportarCsvTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);

        $this->usuario->produtos()->create(['nome' => 'Cimento', 'preco' => 39.9, 'quantidade' => 50, 'categoria_id' => $this->categoriaId()]);
        $this->usuario->produtos()->create(['nome' => 'Areia', 'preco' => 120, 'quantidade' => 3]);
    }

    private function linhas(string $url): array
    {
        $conteudo = $this->actingAs($this->usuario)->get($url)->streamedContent();

        return array_map(fn ($linha) => str_getcsv($linha, ';'), explode("\n", trim($conteudo)));
    }

    public function test_baixa_o_csv_com_os_produtos(): void
    {
        $resposta = $this->actingAs($this->usuario)->get('/produtos/exportar');

        $resposta->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('produtos-', $resposta->headers->get('content-disposition'));
        $this->assertStringStartsWith("\u{FEFF}Nome;Categoria;", $resposta->streamedContent());
    }

    public function test_valores_saem_no_formato_brasileiro(): void
    {
        $linhas = $this->linhas('/produtos/exportar?ordem=nome');

        $this->assertCount(3, $linhas);
        $this->assertSame(['Areia', 'Sem categoria', '', '', '120,00', '3', '10', 'Estoque baixo', '0,00'], $linhas[1]);
        $this->assertSame('Cimento', $linhas[2][0]);
        $this->assertSame('39,90', $linhas[2][4]);
    }

    public function test_usa_os_mesmos_filtros_da_tela(): void
    {
        $linhas = $this->linhas('/produtos/exportar?situacao[]=baixo');

        $this->assertCount(2, $linhas);
        $this->assertSame('Areia', $linhas[1][0]);
    }

    public function test_nao_exporta_produto_de_outro_usuario(): void
    {
        $outro = Usuario::create(['nome' => 'Outra', 'email' => 'outra@teste.com', 'telefone' => '2', 'password' => 'senha12345']);
        $outro->produtos()->create(['nome' => 'Martelo', 'preco' => 35, 'quantidade' => 4]);

        $nomes = array_column(array_slice($this->linhas('/produtos/exportar'), 1), 0);

        $this->assertNotContains('Martelo', $nomes);
    }

    public function test_visitante_nao_exporta(): void
    {
        $this->get('/produtos/exportar')->assertRedirect('/login');
    }
}
