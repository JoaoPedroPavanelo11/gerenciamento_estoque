<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Escolhe o que sai na API. Custo médio e campos internos ficam de fora
class ProdutoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'descricao' => $this->descricao,
            'categoria' => $this->categoria?->nome,
            'fornecedor' => $this->fornecedor?->nome,
            'preco' => (float) $this->preco,
            'quantidade' => $this->quantidade,
            'estoque_minimo' => $this->estoque_minimo,
            'situacao' => $this->situacao(),
            'atualizado_em' => $this->updated_at?->toIso8601String(),
        ];
    }
}
