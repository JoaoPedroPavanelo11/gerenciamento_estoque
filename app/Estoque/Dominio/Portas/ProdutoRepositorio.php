<?php

namespace App\Estoque\Dominio\Portas;

use App\Estoque\Dominio\Produto;

interface ProdutoRepositorio
{
    // Trava o produto até o fim da transação, para duas movimentações ao mesmo tempo não lerem o mesmo saldo
    public function buscarParaAtualizar(int $id): Produto;

    public function salvar(Produto $produto): void;
}
