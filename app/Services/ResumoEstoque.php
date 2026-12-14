<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\HistoricoProduto;
use App\Models\Movimentacao;
use App\Models\Produto;
use App\Models\Usuario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ResumoEstoque
{
    private const LIMITE_ACABANDO = 5;

    public function __construct(
        public readonly int $totalProdutos,
        public readonly int $totalUnidades,
        public readonly array $porSituacao,
        public readonly Collection $acabando,
        public readonly array $entradas,
        public readonly array $saidas,
        public readonly Collection $porCategoria,
    ) {}

    public static function de(Usuario $dono): self
    {
        $produtos = self::contarProdutos($dono);
        $movimentado = self::somarMovimentacoes($dono);

        return new self(
            totalProdutos: (int) $produtos->total,
            totalUnidades: (int) $produtos->unidades,
            porSituacao: [
                'em_estoque' => (int) $produtos->em_estoque,
                'baixo' => (int) $produtos->baixo,
                'esgotado' => (int) $produtos->esgotado,
            ],
            acabando: $dono->produtos()
                ->whereBetween('quantidade', [1, Produto::ESTOQUE_MINIMO - 1])
                ->orderBy('quantidade')
                ->orderBy('nome')
                ->limit(self::LIMITE_ACABANDO)
                ->get(),
            entradas: $movimentado[Movimentacao::ENTRADA],
            saidas: $movimentado[Movimentacao::SAIDA],
            porCategoria: self::contarPorCategoria($dono),
        );
    }

    private static function contarProdutos(Usuario $dono): object
    {
        $minimo = Produto::ESTOQUE_MINIMO;

        return $dono->produtos()
            ->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(quantidade), 0) AS unidades')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantidade >= ? THEN 1 ELSE 0 END), 0) AS em_estoque', [$minimo])
            ->selectRaw('COALESCE(SUM(CASE WHEN quantidade BETWEEN 1 AND ? THEN 1 ELSE 0 END), 0) AS baixo', [$minimo - 1])
            ->selectRaw('COALESCE(SUM(CASE WHEN quantidade = 0 THEN 1 ELSE 0 END), 0) AS esgotado')
            ->first();
    }

    // Só as categorias que têm produto, da maior para a menor. "Sem categoria" fica sempre por último
    private static function contarPorCategoria(Usuario $dono): Collection
    {
        $totais = $dono->produtos()
            ->toBase()
            ->selectRaw('categoria_id, COUNT(*) AS total')
            ->groupBy('categoria_id')
            ->pluck('total', 'categoria_id');

        $categorias = Categoria::todas()
            ->filter(fn (Categoria $categoria) => isset($totais[$categoria->id]))
            ->map(fn (Categoria $categoria) => [
                'slug' => $categoria->slug,
                'nome' => $categoria->nome,
                'quantidade' => (int) $totais[$categoria->id],
            ])
            ->sortBy([['quantidade', 'desc'], ['nome', 'asc']])
            ->values();

        $semCategoria = (int) ($totais[''] ?? 0);

        if ($semCategoria > 0) {
            $categorias->push(['slug' => Categoria::SEM_CATEGORIA, 'nome' => 'Sem categoria', 'quantidade' => $semCategoria]);
        }

        return $categorias;
    }

    // Uma consulta só para os três períodos. Os inícios são calculados no horário de Brasília
    // e convertidos para UTC, que é como o banco guarda as datas
    private static function somarMovimentacoes(Usuario $dono): array
    {
        $agora = CarbonImmutable::now(HistoricoProduto::FUSO);

        $inicio = [
            'hoje' => $agora->startOfDay()->utc(),
            'semana' => $agora->startOfWeek(CarbonImmutable::MONDAY)->utc(),
            'mes' => $agora->startOfMonth()->utc(),
        ];

        // A semana pode ter começado no mês anterior (ex: dia 1 numa sexta)
        $maisAntigo = min($inicio['semana'], $inicio['mes']);

        $linhas = $dono->movimentacoes()
            ->toBase()
            ->select('tipo')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN quantidade ELSE 0 END) AS hoje', [$inicio['hoje']])
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN quantidade ELSE 0 END) AS semana', [$inicio['semana']])
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN quantidade ELSE 0 END) AS mes', [$inicio['mes']])
            ->where('created_at', '>=', $maisAntigo)
            ->groupBy('tipo')
            ->get()
            ->keyBy('tipo');

        $zerado = ['hoje' => 0, 'semana' => 0, 'mes' => 0];

        return collect([Movimentacao::ENTRADA, Movimentacao::SAIDA])
            ->mapWithKeys(fn (string $tipo) => [
                $tipo => isset($linhas[$tipo])
                    ? array_map('intval', array_intersect_key((array) $linhas[$tipo], $zerado))
                    : $zerado,
            ])
            ->all();
    }
}
