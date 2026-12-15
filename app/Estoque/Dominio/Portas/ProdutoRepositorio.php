<?php

namespace App\Estoque\Dominio\Portas;

use App\Estoque\Dominio\Produto;

interface ProdutoRepositorio
{
    // Trava o produto até o fim da transação, para duas movimentações ao mesmo tempo não lerem o mesmo saldo
    public function buscarParaAtualizar(int $id): Produto;

    // Devolve o produto já com o id que recebeu ao ser gravado
    public function adicionar(Produto $produto): Produto;

    // Grava os dados do produto e registra a mudança no histórico
    public function salvar(Produto $produto): void;

    // Grava só saldo e custo, sem histórico: quem chama já registra a movimentação
    public function atualizarSaldo(Produto $produto): void;

    public function remover(int $id): void;
}
