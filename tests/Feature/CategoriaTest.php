<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_as_dezesseis_categorias_ja_vem_cadastradas_com_outros_no_final(): void
    {
        $nomes = Categoria::todas()->pluck('nome');

        $this->assertCount(16, $nomes);
        $this->assertSame('Outros', $nomes->last());
        $this->assertContains('Beleza e higiene', $nomes);
        $this->assertSame('escritorio-papelaria', Categoria::where('nome', 'Escritório/papelaria')->value('slug'));
    }

    public function test_sem_categoria_com_estoque_ignora_esgotados_e_categorizados(): void
    {
        $usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $ferramentas = Categoria::where('slug', 'ferramentas')->first();

        $usuario->produtos()->create(['nome' => 'Antigo', 'preco' => 1, 'quantidade' => 5]);
        $usuario->produtos()->create(['nome' => 'Esgotado', 'preco' => 1, 'quantidade' => 0]);
        $usuario->produtos()->create(['nome' => 'Martelo', 'preco' => 1, 'quantidade' => 5, 'categoria_id' => $ferramentas->id]);

        $this->assertSame(['Antigo'], Produto::semCategoriaComEstoque()->pluck('nome')->all());
    }

    public function test_categoria_com_produto_nao_pode_ser_apagada(): void
    {
        $usuario = Usuario::create(['nome' => 'Loja', 'email' => 'loja@teste.com', 'telefone' => '1', 'password' => 'senha12345']);
        $outros = Categoria::where('slug', 'outros')->first();
        $usuario->produtos()->create(['nome' => 'Coisa', 'preco' => 1, 'quantidade' => 1, 'categoria_id' => $outros->id]);

        $this->expectException(QueryException::class);

        $outros->delete();
    }
}
