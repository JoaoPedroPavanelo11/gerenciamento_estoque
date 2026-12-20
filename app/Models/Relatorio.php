<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Relatorio extends Model
{
    public const PENDENTE = 'pendente';

    public const PRONTO = 'pronto';

    public const FALHOU = 'falhou';

    protected $attributes = [
        'status' => self::PENDENTE,
    ];

    protected $fillable = [
        'nome_arquivo',
        'titulo',
        'cliente',
        'observacao',
        'itens',
    ];

    protected function casts(): array
    {
        return [
            'itens' => 'array',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function estaPronto(): bool
    {
        return $this->status === self::PRONTO;
    }
}
