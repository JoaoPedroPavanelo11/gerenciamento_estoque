<?php

namespace App\Providers;

use App\Conta\Dominio\Portas\EnvioDeBoasVindas;
use App\Conta\Infraestrutura\EnvioDeBoasVindasPorEmail;
use Illuminate\Support\ServiceProvider;

class ContaServiceProvider extends ServiceProvider
{
    public array $bindings = [
        EnvioDeBoasVindas::class => EnvioDeBoasVindasPorEmail::class,
    ];
}
