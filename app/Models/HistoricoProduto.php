<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricoProduto extends Model
{
    protected $table = 'historico_produtos';

    // A tabela so tem created_at (historico nunca é alterado depois de gravado)
    public const UPDATED_AT = null;

    protected $fillable = [
        'produto_id',
        'produto_nome',
        'acao',
        'antes',
        'depois',
    ];

    // Nome que aparece na tela para cada campo do produto (tambem define a ordem)
    public const CAMPOS = [
        'nome' => 'Nome',
        'categoria_id' => 'Categoria',
        'preco' => 'Preço',
        'custo_medio' => 'Custo médio',
        'quantidade' => 'Quantidade',
        'estoque_minimo' => 'Estoque mínimo',
        'descricao' => 'Descrição',
        'fornecedor_id' => 'Fornecedor',
    ];

    // As datas sao gravadas em UTC no banco e mostradas no horario de Brasilia
    public const FUSO = 'America/Sao_Paulo';

    protected function casts(): array
    {
        return [
            // JSON do banco vira array no PHP (e array vira JSON na hora de salvar)
            'antes' => 'array',
            'depois' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    // Ex: "09/12/2026 às 14:32"
    public function dataHora(): string
    {
        $data = $this->created_at->timezone(self::FUSO);

        return $data->format('d/m/Y').' às '.$data->format('H:i');
    }

    // Deixa o valor salvo no historico pronto para mostrar na tela
    public static function formatar(string $campo, mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return match ($campo) {
            'preco', 'custo_medio' => 'R$ '.number_format((float) $valor, 2, ',', '.'),
            'quantidade' => $valor.' un.',
            'categoria_id' => Categoria::todas()->firstWhere('id', $valor)?->nome ?? '—',
            'fornecedor_id' => Fornecedor::find($valor)?->nome ?? 'Fornecedor excluído',
            default => (string) $valor,
        };
    }
}
