<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'nome',
        'descricao',
        'preco',
        'quantidade',
    ];

    // Abaixo desse numero o estoque é considerado baixo
    public const ESTOQUE_MINIMO = 10;

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    // Situacao do produto pela quantidade: 'esgotado' (0), 'baixo' (1 a 9) ou 'em_estoque' (10 ou mais)
    public function situacao(): string
    {
        if ($this->quantidade <= 0) {
            return 'esgotado';
        }

        if ($this->quantidade < self::ESTOQUE_MINIMO) {
            return 'baixo';
        }

        return 'em_estoque';
    }
}
