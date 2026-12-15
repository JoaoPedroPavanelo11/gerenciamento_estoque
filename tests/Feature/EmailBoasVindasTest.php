<?php

namespace Tests\Feature;

use App\Conta\Dominio\Portas\EnvioDeBoasVindas;
use App\Mail\BoasVindas;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailBoasVindasTest extends TestCase
{
    use RefreshDatabase;

    private function cadastrar(array $dados = [])
    {
        return $this->post('/cadastro', array_merge([
            'nome' => 'Mercadinho',
            'email' => 'mercadinho@teste.com',
            'telefone' => '(11) 98765-4321',
            'password' => 'senha12345',
            'password_confirmation' => 'senha12345',
        ], $dados));
    }

    public function test_conta_nova_recebe_o_email_de_boas_vindas(): void
    {
        Mail::fake();

        $this->cadastrar()->assertRedirect('/produtos');

        Mail::assertQueued(BoasVindas::class, function (BoasVindas $email) {
            return $email->hasTo('mercadinho@teste.com') && $email->nome === 'Mercadinho';
        });
        Mail::assertQueuedCount(1);
    }

    public function test_cadastro_recusado_nao_envia_email(): void
    {
        Mail::fake();

        $this->cadastrar(['password_confirmation' => 'outra-senha'])->assertSessionHasErrors('password');

        Mail::assertNothingQueued();
    }

    public function test_login_de_conta_existente_nao_envia_email(): void
    {
        Mail::fake();
        Usuario::create([
            'nome' => 'Loja Antiga',
            'email' => 'antiga@teste.com',
            'telefone' => '11999999999',
            'password' => 'senha12345',
        ]);

        $this->post('/login', ['email' => 'antiga@teste.com', 'password' => 'senha12345'])->assertRedirect('/produtos');

        Mail::assertNothingQueued();
    }

    public function test_o_email_agradece_pelo_nome_e_leva_ao_estoque(): void
    {
        $email = new BoasVindas('Mercadinho');

        $email->assertHasSubject('Obrigado por usar o Gerenciador de Estoque');
        $email->assertSeeInHtml('Olá, Mercadinho!');
        $email->assertSeeInHtml(url('/produtos'));
    }

    public function test_o_envio_vai_para_a_fila_com_o_email_informado(): void
    {
        Mail::fake();

        app(EnvioDeBoasVindas::class)->enviar('Mercadinho', 'mercadinho@teste.com');

        Mail::assertQueued(BoasVindas::class, function (BoasVindas $email) {
            return $email->hasTo('mercadinho@teste.com') && $email->nome === 'Mercadinho';
        });
    }
}
