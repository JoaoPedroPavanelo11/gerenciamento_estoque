<?php

namespace App\Conta\Infraestrutura;

use App\Conta\Dominio\Portas\EnvioDeBoasVindas;
use App\Mail\BoasVindas;
use Illuminate\Support\Facades\Mail;

final class EnvioDeBoasVindasPorEmail implements EnvioDeBoasVindas
{
    public function enviar(string $nome, string $email): void
    {
        Mail::to($email)->send(new BoasVindas($nome));
    }
}
