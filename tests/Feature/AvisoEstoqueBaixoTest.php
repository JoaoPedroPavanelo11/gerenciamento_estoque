<?php

namespace Tests\Feature;

use App\Mail\AvisoEstoqueBaixo;
use App\Models\Produto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AvisoEstoqueBaixoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $loja;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->loja = $this->usuario('loja@teste.com');
    }

    private function usuario(string $email): Usuario
    {
        return Usuario::create(['nome' => 'Loja', 'email' => $email, 'telefone' => '1', 'password' => 'senha12345']);
    }

    private function produto(Usuario $dono, string $nome, int $quantidade, int $estoqueMinimo = 10): Produto
    {
        $produto = $dono->produtos()->create(['nome' => $nome, 'preco' => 10, 'quantidade' => $quantidade]);
        $produto->estoque_minimo = $estoqueMinimo;
        $produto->save();

        return $produto;
    }

    public function test_avisa_quem_tem_produto_para_repor(): void
    {
        $this->produto($this->loja, 'Cimento', 3);
        $this->produto($this->loja, 'Areia', 0);
        $this->produto($this->loja, 'Brita', 50);

        $this->artisan('estoque:avisar-estoque-baixo')
            ->expectsOutput('Aviso enviado para 1 empresa.')
            ->assertSuccessful();

        Mail::assertQueued(AvisoEstoqueBaixo::class, function (AvisoEstoqueBaixo $email) {
            return $email->hasTo('loja@teste.com')
                && $email->acabando->pluck('nome')->all() === ['Cimento']
                && $email->esgotados->pluck('nome')->all() === ['Areia'];
        });
    }

    public function test_nao_avisa_quem_esta_com_o_estoque_em_dia(): void
    {
        $this->produto($this->loja, 'Brita', 50);
        $this->produto($this->loja, 'Lixa', 0, estoqueMinimo: 0);

        $this->artisan('estoque:avisar-estoque-baixo')->expectsOutput('Aviso enviado para 0 empresas.');

        Mail::assertNothingQueued();
    }

    public function test_cada_empresa_recebe_so_os_proprios_produtos(): void
    {
        $outra = $this->usuario('outra@teste.com');
        $this->produto($this->loja, 'Cimento', 3);
        $this->produto($outra, 'Martelo', 1);

        $this->artisan('estoque:avisar-estoque-baixo');

        Mail::assertQueuedCount(2);
        Mail::assertQueued(AvisoEstoqueBaixo::class, fn ($email) => $email->hasTo('outra@teste.com')
            && $email->acabando->pluck('nome')->all() === ['Martelo']);
    }

    public function test_produto_na_lixeira_nao_entra_no_aviso(): void
    {
        $this->produto($this->loja, 'Cimento', 3)->delete();

        $this->artisan('estoque:avisar-estoque-baixo');

        Mail::assertNothingQueued();
    }

    public function test_email_lista_os_produtos(): void
    {
        $email = new AvisoEstoqueBaixo('Loja', collect([$this->produto($this->loja, 'Cimento', 3)]), collect([$this->produto($this->loja, 'Areia', 0)]));

        $email->assertHasSubject('2 produtos precisam de reposição');
        $email->assertSeeInHtml('Cimento');
        $email->assertSeeInHtml('Areia');
        $email->assertSeeInHtml('Abaixo do estoque mínimo');
    }

    public function test_comando_esta_agendado_todo_dia(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('estoque:avisar-estoque-baixo');
    }
}
