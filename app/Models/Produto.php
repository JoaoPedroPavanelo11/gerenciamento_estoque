<?php

namespace App\Models;

use App\Observers\ProdutoObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

// Todo cadastro, edição e exclusão de produto passa pelo ProdutoObserver, que grava o historico
#[ObservedBy(ProdutoObserver::class)]
class Produto extends Model
{
    use Prunable, SoftDeletes;

    // Depois desse tempo na lixeira o produto é apagado de vez (php artisan model:prune, agendado em routes/console.php)
    public const DIAS_NA_LIXEIRA = 30;

    protected $table = 'produtos';

    protected $fillable = [
        'nome',
        'descricao',
        'preco',
        'quantidade',
        'categoria_id',
    ];

    // Com os casts o Laravel compara os valores certinho na edição:
    // "39" e "39.00" sao o mesmo preço, então nao aparecem como mudança no historico
    protected function casts(): array
    {
        return [
            'preco' => 'decimal:2',
            'quantidade' => 'integer',
            'estoque_minimo' => 'integer',
            'custo_medio' => 'decimal:4',
            'custo_pendente' => 'boolean',
        ];
    }

    // Valor sugerido no cadastro. Cada produto pode ter o seu (coluna estoque_minimo)
    public const ESTOQUE_MINIMO = 10;

    protected static function booted(): void
    {
        // Na lixeira a foto continua guardada, para o produto voltar inteiro se for restaurado
        static::forceDeleted(function (Produto $produto) {
            if ($produto->foto) {
                Storage::disk('public')->delete($produto->foto);
            }
        });
    }

    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::DIAS_NA_LIXEIRA));
    }

    public function diasParaSairDaLixeira(): int
    {
        return max(0, (int) ceil(now()->diffInDays($this->deleted_at->copy()->addDays(self::DIAS_NA_LIXEIRA))));
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }

    // Produto antigo, de antes da categoria ser obrigatória, que ainda tem unidades em estoque
    public function scopeSemCategoriaComEstoque(Builder $query): void
    {
        $query->whereNull('categoria_id')->where('quantidade', '>', 0);
    }

    public function scopeEstoqueBaixo(Builder $query): void
    {
        $query->where('quantidade', '>', 0)->whereColumn('quantidade', '<', 'estoque_minimo');
    }

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(Movimentacao::class);
    }

    // 'esgotado' (0), 'baixo' (abaixo do mínimo do produto) ou 'em_estoque'
    public function situacao(): string
    {
        if ($this->quantidade <= 0) {
            return 'esgotado';
        }

        if ($this->quantidade < ($this->estoque_minimo ?? self::ESTOQUE_MINIMO)) {
            return 'baixo';
        }

        return 'em_estoque';
    }
}
