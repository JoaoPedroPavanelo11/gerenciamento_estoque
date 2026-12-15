<?php

namespace App\Providers;

use App\Assistente\Dominio\Portas\BuscaDeCategorias;
use App\Assistente\Dominio\Portas\BuscaDeProdutos;
use App\Assistente\Dominio\Portas\ComandoPendente;
use App\Assistente\Dominio\Portas\InterpretadorDeMensagem;
use App\Assistente\Infraestrutura\ComandoPendenteNaSessao;
use App\Assistente\Infraestrutura\EloquentBuscaDeCategorias;
use App\Assistente\Infraestrutura\EloquentBuscaDeProdutos;
use App\Assistente\Infraestrutura\InterpretadorDeComandosFixos;
use Illuminate\Support\ServiceProvider;

class AssistenteServiceProvider extends ServiceProvider
{
    public array $bindings = [
        InterpretadorDeMensagem::class => InterpretadorDeComandosFixos::class,
        ComandoPendente::class => ComandoPendenteNaSessao::class,
        BuscaDeProdutos::class => EloquentBuscaDeProdutos::class,
        BuscaDeCategorias::class => EloquentBuscaDeCategorias::class,
    ];
}
