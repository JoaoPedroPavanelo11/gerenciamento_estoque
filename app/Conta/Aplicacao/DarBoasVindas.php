<?php

namespace App\Conta\Aplicacao;

use App\Conta\Dominio\Portas\EnvioDeBoasVindas;

final class DarBoasVindas
{
    public function __construct(
        private EnvioDeBoasVindas $envio,
    ) {}

    public function executar(string $nome, string $email): void
    {
        $this->envio->enviar($nome, $email);
    }
}
