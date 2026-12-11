<?php

namespace App\Http\Controllers;

abstract class Controller
{
    // Converte valor em reais do formato brasileiro para o formato do banco
    //   "1.500,90" -> "1500.90"   "10,5" -> "10.5"   "1.500" -> "1500"   "10" -> "10"
    // Se vier algo que nao é numero, devolve como veio e a validação (numeric) acusa o erro
    protected function precoParaNumero(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        $valor = str_replace(['R$', ' '], '', $valor);

        if (str_contains($valor, ',')) {
            // Tem virgula: os pontos sao de milhar e a virgula separa os centavos
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $valor)) {
            // So pontos de milhar, sem centavos (ex: 1.500)
            $valor = str_replace('.', '', $valor);
        }

        return $valor;
    }
}
