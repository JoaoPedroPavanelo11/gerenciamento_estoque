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

    public function test_busca_produto_pelo_nome_ignorando_maiusculas_e_so_do_usuario(): void
    {
        $dono = $this->usuario('dono@teste.com');
        $outro = $this->usuario('outro@teste.com');
        $agua = $dono->produtos()->create(['nome' => 'Água Sanitária', 'preco' => 5, 'quantidade' => 2]);
        $outro->produtos()->create(['nome' => 'Água Sanitária', 'preco' => 5, 'quantidade' => 2]);

        $busca = new EloquentBuscaDeProdutos;

        $this->assertSame([$agua->id], $busca->idsPorNome($dono->id, '  ÁGUA sanitária '));
        $this->assertSame([], $busca->idsPorNome($dono->id, 'Água'));
    }

    public function test_busca_categoria_sem_acento_e_sem_maiusculas(): void
    {
        $busca = new EloquentBuscaDeCategorias;

        $this->assertSame(Categoria::where('nome', 'Eletrônicos')->value('id'), $busca->idPorNome('eletronicos'));
        $this->assertSame(Categoria::where('nome', 'Escritório/papelaria')->value('id'), $busca->idPorNome('escritorio papelaria'));
        $this->assertNull($busca->idPorNome('Pedras'));
        $this->assertContains('Material', $busca->nomes());
    }

    public function test_sessao_guarda_e_devolve_o_mesmo_comando(): void
    {
        $pendente = new ComandoPendenteNaSessao($this->app['session.store']);

        $pendente->guardar(new Cadastro('Brita', 12.0, 7.5, 'Material', 8));
        $this->assertEquals(new Cadastro('Brita', 12.0, 7.5, 'Material', 8), $pendente->pegar());

        $pendente->guardar(new Saida('Areia', 3));
        $this->assertEquals(new Saida('Areia', 3), $pendente->pegar());

        $pendente->descartar();
        $this->assertNull($pendente->pegar());
    }

    public function test_sessao_ignora_tipo_desconhecido(): void
    {
        $this->app['session.store']->put('assistente.comando_pendente', ['tipo' => 'App\\Models\\Usuario', 'dados' => []]);

        $this->assertNull((new ComandoPendenteNaSessao($this->app['session.store']))->pegar());
    }
}
