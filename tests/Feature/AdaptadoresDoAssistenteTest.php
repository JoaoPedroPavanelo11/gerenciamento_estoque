<?php

namespace Tests\Feature;

use App\Assistente\Dominio\Comandos\Cadastro;
use App\Assistente\Dominio\Comandos\Saida;
use App\Assistente\Infraestrutura\ComandoPendenteNaSessao;
use App\Assistente\Infraestrutura\EloquentBuscaDeCategorias;
use App\Assistente\Infraestrutura\EloquentBuscaDeProdutos;
use App\Models\Categoria;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdaptadoresDoAssistenteTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $email): Usuario
    {
        return Usuario::create(['nome' => 'Loja', 'email' => $email, 'telefone' => '11999999999', 'password' => 'senha12345']);
    }

    public function test_nome_do_produto_so_entre_os_do_usuario(): void
    {
        $dono = $this->usuario('dono@teste.com');
        $outro = $this->usuario('outro@teste.com');
        $areia = $dono->produtos()->create(['nome' => 'Areia', 'preco' => 5, 'quantidade' => 2]);
        $martelo = $outro->produtos()->create(['nome' => 'Martelo', 'preco' => 5, 'quantidade' => 2]);

        $busca = new EloquentBuscaDeProdutos;

        $this->assertSame('Areia', $busca->nomeDoProduto($dono->id, $areia->id));
        $this->assertNull($busca->nomeDoProduto($dono->id, $martelo->id));
        $this->assertNull($busca->nomeDoProduto($dono->id, 999));
    }

    public function test_nome_existente_ignora_maiusculas_e_acentos_e_so_do_usuario(): void
    {
        $dono = $this->usuario('dono@teste.com');
        $outro = $this->usuario('outro@teste.com');
        $dono->produtos()->create(['nome' => 'Água Sanitária', 'preco' => 5, 'quantidade' => 2]);
        $outro->produtos()->create(['nome' => 'Martelo', 'preco' => 5, 'quantidade' => 2]);

        $busca = new EloquentBuscaDeProdutos;

        $this->assertTrue($busca->existeProdutoChamado($dono->id, '  ÁGUA sanitária '));
        $this->assertFalse($busca->existeProdutoChamado($dono->id, 'Água'));
        $this->assertFalse($busca->existeProdutoChamado($dono->id, 'Martelo'));
    }

    public function test_lista_os_produtos_do_usuario_em_ordem_alfabetica(): void
    {
        $dono = $this->usuario('dono@teste.com');
        $dono->produtos()->create(['nome' => 'Cimento', 'preco' => 42, 'quantidade' => 4]);
        $dono->produtos()->create(['nome' => 'Areia', 'preco' => 9.5, 'quantidade' => 10]);
        $this->usuario('outro@teste.com')->produtos()->create(['nome' => 'Martelo', 'preco' => 5, 'quantidade' => 2]);

        $lista = (new EloquentBuscaDeProdutos)->listar($dono->id);

        $this->assertSame(['Areia', 'Cimento'], array_column($lista, 'nome'));
        $this->assertSame(9.5, $lista[0]['preco']);
        $this->assertSame(0.0, $lista[0]['custoMedio']);
        $this->assertSame(10, $lista[0]['quantidade']);
    }

    public function test_categorias(): void
    {
        $busca = new EloquentBuscaDeCategorias;
        $material = Categoria::where('nome', 'Material')->value('id');

        $this->assertSame('Material', $busca->nomeDaCategoria($material));
        $this->assertNull($busca->nomeDaCategoria(999));
        $this->assertContains(['id' => $material, 'nome' => 'Material'], $busca->listar());
    }

    public function test_sessao_guarda_e_devolve_o_mesmo_comando(): void
    {
        $pendente = new ComandoPendenteNaSessao($this->app['session.store']);

        $pendente->guardar(new Cadastro('Brita', 8, 12.0, 7.5, 3, 'Material'));
        $this->assertEquals(new Cadastro('Brita', 8, 12.0, 7.5, 3, 'Material'), $pendente->pegar());

        $pendente->guardar(new Saida(1, 'Areia', 3));
        $this->assertEquals(new Saida(1, 'Areia', 3), $pendente->pegar());

        $pendente->descartar();
        $this->assertNull($pendente->pegar());
    }

    public function test_sessao_ignora_tipo_desconhecido(): void
    {
        $this->app['session.store']->put('assistente.comando_pendente', ['tipo' => 'App\\Models\\Usuario', 'dados' => []]);

        $this->assertNull((new ComandoPendenteNaSessao($this->app['session.store']))->pegar());
    }

    public function test_sessao_ignora_comando_no_formato_antigo(): void
    {
        $this->app['session.store']->put('assistente.comando_pendente', ['tipo' => 'entrada', 'dados' => ['produto' => 'Areia', 'quantidade' => 3, 'custoUnitario' => null]]);

        $this->assertNull((new ComandoPendenteNaSessao($this->app['session.store']))->pegar());
    }
}
