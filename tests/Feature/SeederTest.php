<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_conta_de_demonstracao_consegue_entrar(): void
    {
        $this->seed();

        $this->post('/login', ['email' => DatabaseSeeder::EMAIL_DEMO, 'password' => DatabaseSeeder::SENHA_DEMO])
            ->assertRedirect('/produtos');
    }

    public function test_produtos_da_demonstracao_tem_dono_custo_categoria_e_movimentacoes(): void
    {
        $this->seed();

        $demo = Usuario::where('email', DatabaseSeeder::EMAIL_DEMO)->firstOrFail();

        $this->assertNotNull($demo->chave_acesso);
        $this->assertSame(12, $demo->produtos()->count());
        $this->assertSame(0, $demo->produtos()->whereNull('categoria_id')->count());
        $this->assertSame(0, $demo->produtos()->where('custo_medio', 0)->count());
        $this->assertTrue($demo->movimentacoes()->where('motivo', 'venda')->exists());
        $this->assertTrue($demo->historicoProdutos()->exists());
        $this->assertSame(2, $demo->fornecedores()->count());
        $this->assertSame(0, $demo->produtos()->whereNull('fornecedor_id')->count());
    }

    public function test_rodar_de_novo_nao_duplica_nada(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(1, Usuario::count());
        $this->assertSame(12, Usuario::firstOrFail()->produtos()->count());
        $this->assertSame(2, Usuario::firstOrFail()->fornecedores()->count());
    }
}
