<?php

namespace Tests\Feature;

use App\Conta\Dominio\Portas\EnvioDeBoasVindas;
use App\Mail\BoasVindas;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailBoasVindasTest extends TestCase
{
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
