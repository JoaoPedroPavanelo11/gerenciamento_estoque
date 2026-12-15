<?php

namespace App\Providers;

use App\Estoque\Dominio\Portas\MovimentacaoRepositorio;
use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Portas\Transacao;
use App\Estoque\Infraestrutura\EloquentMovimentacaoRepositorio;
use App\Estoque\Infraestrutura\EloquentProdutoRepositorio;
use App\Estoque\Infraestrutura\TransacaoLaravel;
use Illuminate\Support\ServiceProvider;

class EstoqueServiceProvider extends ServiceProvider
{
    public array $bindings = [
        ProdutoRepositorio::class => EloquentProdutoRepositorio::class,
        MovimentacaoRepositorio::class => EloquentMovimentacaoRepositorio::class,
        Transacao::class => TransacaoLaravel::class,
    ];
}
