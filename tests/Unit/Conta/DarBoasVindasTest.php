<?php

namespace Tests\Unit\Conta;

use App\Conta\Aplicacao\DarBoasVindas;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Conta\EmMemoria\EnvioDeBoasVindasEmMemoria;

class DarBoasVindasTest extends TestCase
{
    public function test_envia_as_boas_vindas_para_o_email_da_conta_nova(): void
    {
        $envio = new EnvioDeBoasVindasEmMemoria;

        (new DarBoasVindas($envio))->executar('Mercadinho', 'mercadinho@teste.com');

        $this->assertSame([['nome' => 'Mercadinho', 'email' => 'mercadinho@teste.com']], $envio->enviados);
    }
}
