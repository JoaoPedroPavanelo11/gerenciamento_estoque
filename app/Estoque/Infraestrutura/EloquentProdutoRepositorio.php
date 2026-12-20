<?php

namespace App\Estoque\Infraestrutura;

use App\Estoque\Dominio\Portas\ProdutoRepositorio;
use App\Estoque\Dominio\Produto;
use App\Estoque\Dominio\ProdutoNaoEncontrado;
use App\Models\Produto as ProdutoModel;

// O histórico de cadastro, edição e exclusão é gravado pelo ProdutoObserver,
// que o Eloquent dispara no save() e no delete() deste adapter
class EloquentProdutoRepositorio implements ProdutoRepositorio
{
    public function buscarParaAtualizar(int $id): Produto
    {
        return $this->paraDominio($this->modelo($id, travar: true));
    }

    public function adicionar(Produto $produto): Produto
    {
        $modelo = new ProdutoModel;
        $modelo->usuario_id = $produto->usuarioId();
        $this->preencher($modelo, $produto);
        $modelo->save();

        return $this->paraDominio($modelo);
    }

    public function salvar(Produto $produto): void
    {
        $modelo = $this->modelo($produto->id());
        $this->preencher($modelo, $produto);
        $modelo->save();
    }

    public function atualizarSaldo(Produto $produto): void
    {
        ProdutoModel::whereKey($produto->id())->update([
            'quantidade' => $produto->quantidade(),
            'custo_medio' => $produto->custoMedio(),
            'custo_pendente' => $produto->custoPendente(),
        ]);
    }

    public function remover(int $id): void
    {
        $this->modelo($id)->delete();
    }

    private function modelo(int $id, bool $travar = false): ProdutoModel
    {
        $consulta = ProdutoModel::whereKey($id)->whereNotNull('usuario_id');

        if ($travar) {
            $consulta->lockForUpdate();
        }

        return $consulta->first() ?? throw ProdutoNaoEncontrado::comId($id);
    }

    private function preencher(ProdutoModel $modelo, Produto $produto): void
    {
        $modelo->nome = $produto->nome();
        $modelo->descricao = $produto->descricao();
        $modelo->preco = $produto->preco();
        $modelo->categoria_id = $produto->categoriaId();
        $modelo->quantidade = $produto->quantidade();
        $modelo->custo_medio = $produto->custoMedio();
        $modelo->custo_pendente = $produto->custoPendente();
        $modelo->estoque_minimo = $produto->estoqueMinimo();
        $modelo->fornecedor_id = $produto->fornecedorId();
    }

    private function paraDominio(ProdutoModel $modelo): Produto
    {
        return new Produto(
            $modelo->id,
            $modelo->usuario_id,
            $modelo->nome,
            $modelo->quantidade,
            (float) $modelo->custo_medio,
            (bool) $modelo->custo_pendente,
            (float) $modelo->preco,
            $modelo->descricao,
            $modelo->categoria_id,
            $modelo->estoque_minimo,
            $modelo->fornecedor_id,
        );
    }
}
