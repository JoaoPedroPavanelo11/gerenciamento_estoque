<?php

namespace Tests\Unit\Conta\EmMemoria;

use App\Conta\Dominio\Portas\EnvioDeBoasVindas;

class EnvioDeBoasVindasEmMemoria implements EnvioDeBoasVindas
{
    public array $enviados = [];

    public function enviar(string $nome, string $email): void
    {
        $this->enviados[] = ['nome' => $nome, 'email' => $email];
    }
}
