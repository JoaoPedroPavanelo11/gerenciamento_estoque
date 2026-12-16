<?php

namespace App\Assistente\Dominio;

final class Reais
{
    public static function formatar(float $valor): string
    {
        return 'R$ '.number_format($valor, 2, ',', '.');
    }
}
