<?php

namespace App\Estoque\Dominio;

enum TipoMovimentacao: string
{
    case Entrada = 'entrada';
    case Saida = 'saida';
}
