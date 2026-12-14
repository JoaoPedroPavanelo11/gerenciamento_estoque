<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Movimentacao extends Model
{
    protected $table = 'movimentacoes';

    public const UPDATED_AT = null;

    public const ENTRADA = 'entrada';

    public const SAIDA = 'saida';

    public const MOTIVOS_ENTRADA = [
        'compra' => 'Compra / reposição',
        'devolucao_cliente' => 'Devolução de cliente',
        'ajuste' => 'Ajuste de inventário',
        'estoque_inicial' => 'Estoque inicial',
    ];

    public const MOTIVOS_SAIDA = [
        'venda' => 'Venda',
        'perda' => 'Perda / avaria',
        'uso_interno' => 'Uso interno',
        'devolucao_fornecedor' => 'Devolução ao fornecedor',
        'ajuste' => 'Ajuste de inventário',
    ];

    // Motivos que o usuário escolhe na tela. "Ajuste" e "estoque inicial" o sistema gera sozinho
    public static function motivosManuais(string $tipo): array
    {
        $motivos = $tipo === self::ENTRADA ? self::MOTIVOS_ENTRADA : self::MOTIVOS_SAIDA;

        return array_diff_key($motivos, array_flip(['ajuste', 'estoque_inicial']));
    }

    protected $fillable = [
        'produto_id',
        'produto_nome',
        'tipo',
        'motivo',
        'quantidade',
        'saldo_anterior',
        'saldo_posterior',
        'custo_unitario',
        'valor_unitario',
        'observacao',
    ];

    protected function casts(): array
    {
        return [
            'quantidade' => 'integer',
            'saldo_anterior' => 'integer',
            'saldo_posterior' => 'integer',
            'custo_unitario' => 'decimal:4',
            'valor_unitario' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    public function ehEntrada(): bool
    {
        return $this->tipo === self::ENTRADA;
    }

    public function nomeDoMotivo(): string
    {
        $motivos = $this->ehEntrada() ? self::MOTIVOS_ENTRADA : self::MOTIVOS_SAIDA;

        return $motivos[$this->motivo] ?? $this->motivo;
    }

    public function lucro(): ?float
    {
        if ($this->valor_unitario === null) {
            return null;
        }

        return ($this->valor_unitario - $this->custo_unitario) * $this->quantidade;
    }
}
