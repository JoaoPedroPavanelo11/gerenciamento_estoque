<?php

namespace App\Conta\Dominio\Portas;

interface EnvioDeBoasVindas
{
    public function enviar(string $nome, string $email): void;
}
